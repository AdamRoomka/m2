<?php

declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '0');
set_time_limit(0);
ini_set('memory_limit', '1024M');

$error_msg = "";
$res_img = null;

class ImageScrambler
{
    public static function process(string $tmpPath, int $stage, int $key, bool $reverse): string
    {
        $info = @getimagesize($tmpPath);
        if (!$info)
            throw new Exception("Nieprawidłowy plik.");

        $img = match ($info[2]) {
            IMAGETYPE_JPEG => imagecreatefromjpeg($tmpPath),
            IMAGETYPE_PNG => imagecreatefrompng($tmpPath),
            IMAGETYPE_BMP => function_exists('imagecreatefrombmp') ? imagecreatefrombmp($tmpPath) : null,
            default => throw new Exception("Nieobsługiwany format."),
        };

        if (!$img)
            throw new Exception("Nie udało się załadować obrazu.");

        $result = self::transform($img, $stage, $key, $reverse);
        ob_start();
        imagepng($result);
        $data = base64_encode(ob_get_clean());
        imagedestroy($img);
        imagedestroy($result);
        return $data;
    }

    private static function transform(GdImage $im, int $stage, int $key, bool $reverse): GdImage
    {
        $w = imagesx($im);
        $h = imagesy($im);
        $new = imagecreatetruecolor($w, $h);

        imagealphablending($new, false);
        imagesavealpha($new, true);

        if ($stage === 1) {
            for ($y = 0; $y < $h; $y++) {
                $shift = $key % $w;
                if ($reverse)
                    $shift = ($w - $shift) % $w;
                for ($x = 0; $x < $w; $x++) {
                    imagesetpixel($new, ($x + $shift) % $w, $y, imagecolorat($im, $x, $y));
                }
            }
        } else {
            $total = $w * $h;
            $pixels = range(0, $total - 1);
            mt_srand($key);
            for ($i = $total - 1; $i > 0; $i--) {
                $j = mt_rand(0, $i);
                [$pixels[$i], $pixels[$j]] = [$pixels[$j], $pixels[$i]];
            }

            $inverse = [];
            foreach ($pixels as $i => $p) {
                $inverse[$p] = $i;
            }

            for ($i = 0; $i < $total; $i++) {
                if ($reverse) {
                    $sIdx = $i;

                    $ox = $sIdx % $w;
                    $oy = intdiv($sIdx, $w);

                    $rgb = imagecolorat($im, $ox, $oy);

                    if ($stage === 3) {
                        $xor_val = ($key + ($sIdx % 256)) % 256;

                        $a = ($rgb >> 24) & 0x7F;
                        $r = ($rgb >> 16) & 0xFF;
                        $g = ($rgb >> 8) & 0xFF;
                        $b = $rgb & 0xFF;

                        $r ^= $xor_val;
                        $g ^= $xor_val;
                        $b ^= $xor_val;

                        $rgb = imagecolorallocatealpha($new, $r, $g, $b, $a);
                    }

                    $tIdx = $inverse[$i];

                    $nx = $tIdx % $w;
                    $ny = intdiv($tIdx, $w);

                    imagesetpixel($new, $nx, $ny, $rgb);
                } else {
                    $sIdx = $i;
                    $tIdx = $pixels[$i];

                    $ox = $sIdx % $w;
                    $oy = intdiv($sIdx, $w);

                    $rgb = imagecolorat($im, $ox, $oy);

                    if ($stage === 3) {
                        $xor_val = ($key + ($tIdx % 256)) % 256;

                        $a = ($rgb >> 24) & 0x7F;
                        $r = ($rgb >> 16) & 0xFF;
                        $g = ($rgb >> 8) & 0xFF;
                        $b = $rgb & 0xFF;

                        $r ^= $xor_val;
                        $g ^= $xor_val;
                        $b ^= $xor_val;

                        $rgb = imagecolorallocatealpha($new, $r, $g, $b, $a);
                    }

                    $nx = $tIdx % $w;
                    $ny = intdiv($tIdx, $w);

                    imagesetpixel($new, $nx, $ny, $rgb);
                }
            }
        }

        return $new;
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['img'])) {
    try {
        if ($_FILES['img']['error'] !== UPLOAD_ERR_OK)
            throw new Exception("Błąd pliku.");
        if ($_FILES['img']['size'] > 5 * 1024 * 1024)
            throw new Exception("Za duży plik.");
        $stage = in_array((int) $_POST['stage'], [1, 2, 3]) ? (int) $_POST['stage'] : 1;
        $key = max(0, (int) $_POST['key']);
        $reverse = $_POST['mode'] === 'unscramble';
        $res_img = ImageScrambler::process($_FILES['img']['tmp_name'], $stage, $key, $reverse);
    } catch (Exception $e) {
        $error_msg = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="pl">

<head>
    <meta charset="UTF-8">
    <title>Projekt UwB</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 20px;
            font-family: sans-serif;
            background: #f4f4f9;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }

        .wrapper {
            width: 100%;
            max-width: 1280px;
        }

        .logo {
            text-align: center;
            margin-bottom: 10px;
        }

        .logo img {
            height: 80px;
        }

        .container {
            display: flex;
            width: 100%;
            height: 85vh;
            background: white;
        }

        .panel {
            flex: 1;
            padding: 30px;
            overflow-y: auto;
        }

        .left-panel {
            border-right: 1px solid #eee;
        }

        .right-panel {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }

        h2 {
            color: #d32f2f;
            margin-top: 0;
        }

        input,
        select,
        button {
            width: 100%;
            padding: 12px;
            margin: 10px 0;
            border: 1px solid #ccc;
        }

        .btn-download {
            display: inline-block;
            background: #007bff;
            color: white;
            text-decoration: none;
            padding: 10px 20px;
            margin-bottom: 10px;
            font-weight: bold;
        }

        .error {
            color: red;
            font-weight: bold;
        }

        img.result {
            max-width: 100%;
            max-height: 60vh;
            border: 1px solid #ddd;
            object-fit: contain;
        }
    </style>
</head>

<body>
    <div class="wrapper">
        <div class="container">
            <div class="panel left-panel">
            <div class="logo">
            <img src="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQUUBz0uGr8h3iKuR3tSsupl9eL1t-HPFqL3A&s"
                style="mask-image: radial-gradient(circle, rgba(0,0,0,1) 95%, rgba(0,0,0,0) 100%); width: 40%; height: auto;">
        </div>
                <h2>Laboratorium UwB</h2>
                <?php if (!empty($error_msg)): ?>
                    <p class="error">
                        <?= htmlspecialchars($error_msg) ?>
                    </p>
                <?php endif; ?>
                <form method="POST" enctype="multipart/form-data">
                    <label>Plik:</label><input type="file" name="img" required>
                    <label>Etap:</label>
                    <select name="stage">
                        <option value="1">Etap 1: Naiwny</option>
                        <option value="2">Etap 2: Permutacja</option>
                        <option value="3">Etap 3: Permutacja + XOR</option>
                    </select>
                    <input type="number" name="key" value="123" placeholder="Klucz">
                    <button type="submit" name="mode" value="scramble"
                        style="background:#d32f2f; color:white; border:none; cursor:pointer;">SCRAMBLING</button>
                    <button type="submit" name="mode" value="unscramble"
                        style="background:#388e3c; color:white; border:none; cursor:pointer;">UNSCRAMBLING</button>
                </form>
            </div>
            <div class="panel right-panel">
                <?php if ($res_img): ?>
                    <a href="data:image/png;base64,<?= $res_img ?>" download="wynik.png" class="btn-download">POBIERZ</a>
                    <img class="result" src="data:image/png;base64,<?= $res_img ?>">
                <?php else: ?>
                    <p style="color: #888;">Wybierz plik i wykonaj akcję</p>
                <?php endif; ?>
            </div>
        </div>

    </div>
</body>

</html>