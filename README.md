# Image Scrambler - Projekt UwB

Narzędzie służące do edukacyjnej manipulacji obrazem, pozwalające na szyfrowanie (**scrambling**) oraz deszyfrowanie (**unscrambling**) plików graficznych przy użyciu trzech stopni zaawansowania algorytmów.

## Demo

Możesz przetestować działanie programu tutaj:
**[https://m2.romka.lt/](https://m2.romka.lt/)**

## Jak uruchomić (własna instancja)

1.  **Wymagania:** Serwer WWW z zainstalowanym PHP (wersja 7.4 lub nowsza) oraz aktywnym rozszerzeniem `gd` (wymagane do przetwarzania obrazów).
2.  **Instalacja:** Instalujemy XAMPP i umieszczamy plik `index.php` w folder "m2" ktory folder będzie się znajdować w "\xampp\htdocs".
3.  **Start:** Otwórz przeglądarkę i wpisz adres swojego serwera **localhost/m2**.

## Panel sterowania

* **Plik** — wybierz zdjęcie z dysku, które chcesz przetworzyć (obsługiwane: JPG, PNG, BMP).
* **Etap** — wybierz algorytm:
    * **Etap 1: Naiwny** — przesunięcie wierszy (shift) w oparciu o klucz.
    * **Etap 2: Permutacja** — pseudolosowe przemieszanie wszystkich pikseli obrazu przy użyciu klucza jako ziarna (seed).
    * **Etap 3: Permutacja + XOR** — łączy permutację z operacją XOR na kanałach RGB każdego piksela.
* **Klucz** — dowolna liczba całkowita, która służy jako "hasło" do szyfrowania i deszyfrowania.
    * *Uwaga: Aby odczytać plik, musisz użyć tego samego klucza, którym go zaszyfrowałeś!*

## Przyciski

* **SCRAMBLING** — uruchamia proces zaciemniania obrazu na podstawie wybranych ustawień.
* **UNSCRAMBLING** — próbuje odwrócić proces dla przesłanego (już zaszyfrowanego) pliku.

## Informacje techniczne

Projekt wykorzystuje bibliotekę GD do operacji na pikselach.
* W przypadku etapu 2 i 3, funkcja `mt_srand($key)` zapewnia deterministyczną pseudolosowość, co pozwala na odtworzenie układu pikseli przy użyciu tego samego klucza.
* Operacja XOR w trzecim etapie wykorzystuje właściwość A ⊕ B ⊕ B = A, co umożliwia łatwe deszyfrowanie kolorów.