/* ============================================================================
   WAPRO Mag - rozpoznanie struktury definicji produktow (TYLKO ODCZYT)
   Projekt: InterDecor B2B - definicja i zlecenie produkcyjne z zamowienia

   Skrypt niczego nie zmienia w bazie WAPRO: zawiera wylacznie zapytania SELECT.
   Jedyne, co tworzy, to tabela tymczasowa #param w tempdb (znika po zamknieciu
   okna zapytania).

   JAK URUCHOMIC (SQL Server Management Studio)
   1. Polacz sie z serwerem SQL, na ktorym jest baza WAPRO.
   2. Na liscie baz (lewy gorny rog) wybierz KOPIE TESTOWA bazy WAPRO.
   3. Uzupelnij dwie wartosci w sekcji PARAMETRY ponizej.
   4. Menu Query > Results To > Results to Text (Ctrl+T).
   5. Uruchom (F5). Kliknij w wynik, Ctrl+A, Ctrl+C, wklej do pliku .txt
      i odeslij ten plik.

   Jesli ktoras sekcja zglosi blad (np. brak tabeli lub kolumny), pozostale
   sekcje i tak sie wykonaja. Blad tez jest dla mnie informacja - zostaw go
   w wyniku.
   ============================================================================ */

SET NOCOUNT ON;
GO

/* ------------------------------ PARAMETRY --------------------------------- */
IF OBJECT_ID('tempdb..#param') IS NOT NULL DROP TABLE #param;
CREATE TABLE #param (
    IndeksProduktu varchar(100) NOT NULL,
    NumerZO        varchar(100) NOT NULL
);
INSERT INTO #param (IndeksProduktu, NumerZO)
VALUES (
    'TU-WPISZ-INDEKS-WYROBU',    -- indeks katalogowy albo handlowy wyrobu, ktory ma recznie zalozony wariant
    'TU-WPISZ-NUMER-ZAMOWIENIA'  -- pelny numer zamowienia testowego w WAPRO albo numer zamowienia ze sklepu
);
GO

/* --------------------------------------------------------------------------- */
SELECT '=== 00. Serwer, baza, parametry ===' AS sekcja;
SELECT @@VERSION AS wersja_sql;
SELECT DB_NAME() AS baza, SUSER_SNAME() AS login_sql, GETDATE() AS kiedy;
SELECT IndeksProduktu, NumerZO FROM #param;
GO

/* --------------------------------------------------------------------------- */
SELECT '=== 01. Tabele zwiazane z definicjami, wariantami, zleceniami, operacjami dodatkowymi ===' AS sekcja;
SELECT t.TABLE_SCHEMA AS schemat,
       t.TABLE_NAME   AS tabela,
       (SELECT SUM(p.rows)
          FROM sys.partitions p
         WHERE p.object_id = OBJECT_ID(QUOTENAME(t.TABLE_SCHEMA) + '.' + QUOTENAME(t.TABLE_NAME))
           AND p.index_id IN (0, 1)) AS wierszy
FROM INFORMATION_SCHEMA.TABLES t
WHERE t.TABLE_TYPE = 'BASE TABLE'
  AND (UPPER(t.TABLE_NAME) LIKE '%DEFINICJ%'
    OR UPPER(t.TABLE_NAME) LIKE '%WARIANT%'
    OR UPPER(t.TABLE_NAME) LIKE '%ZLECEN%'
    OR UPPER(t.TABLE_NAME) LIKE '%SKLADNIK%'
    OR UPPER(t.TABLE_NAME) LIKE '%MAGEXT%'
    OR UPPER(t.TABLE_NAME) LIKE '%OPERACJ%')
ORDER BY t.TABLE_NAME;
GO

/* --------------------------------------------------------------------------- */
SELECT '=== 02. Kolumny kluczowych tabel ===' AS sekcja;
SELECT c.TABLE_NAME               AS tabela,
       c.ORDINAL_POSITION         AS nr,
       c.COLUMN_NAME              AS kolumna,
       c.DATA_TYPE                AS typ,
       c.CHARACTER_MAXIMUM_LENGTH AS dlugosc,
       c.NUMERIC_PRECISION        AS precyzja,
       c.NUMERIC_SCALE            AS skala,
       c.IS_NULLABLE              AS pusta,
       c.COLUMN_DEFAULT           AS domyslna,
       COLUMNPROPERTY(OBJECT_ID(QUOTENAME(c.TABLE_SCHEMA) + '.' + QUOTENAME(c.TABLE_NAME)),
                      c.COLUMN_NAME, 'IsIdentity') AS autonumer
FROM INFORMATION_SCHEMA.COLUMNS c
WHERE UPPER(c.TABLE_NAME) IN ('DEFINICJA_PRODUKTU', 'POZYCJA_ZAMOWIENIA', 'ZAMOWIENIE')
   OR UPPER(c.TABLE_NAME) LIKE '%WARIANT%'
   OR UPPER(c.TABLE_NAME) LIKE '%MAGEXT%'
   OR (UPPER(c.TABLE_NAME) LIKE '%ZLECEN%' AND UPPER(c.TABLE_NAME) NOT LIKE '%SERWIS%')
   OR (UPPER(c.TABLE_NAME) = 'ARTYKUL'
       AND (UPPER(c.COLUMN_NAME) LIKE 'ID[_]%'
         OR UPPER(c.COLUMN_NAME) LIKE '%RODZAJ%'
         OR UPPER(c.COLUMN_NAME) LIKE '%INDEKS%'
         OR UPPER(c.COLUMN_NAME) LIKE '%PROD%'
         OR UPPER(c.COLUMN_NAME) LIKE '%JEDN%'
         OR UPPER(c.COLUMN_NAME) = 'NAZWA'))
ORDER BY c.TABLE_NAME, c.ORDINAL_POSITION;
GO

/* --------------------------------------------------------------------------- */
SELECT '=== 03. Kolumny w calej bazie, ktore wskazuja na wariant lub definicje ===' AS sekcja;
SELECT c.TABLE_NAME AS tabela, c.COLUMN_NAME AS kolumna, c.DATA_TYPE AS typ
FROM INFORMATION_SCHEMA.COLUMNS c
WHERE UPPER(c.COLUMN_NAME) LIKE '%WARIANT%'
   OR UPPER(c.COLUMN_NAME) LIKE '%DEFINICJ%'
ORDER BY c.TABLE_NAME, c.COLUMN_NAME;
GO

/* --------------------------------------------------------------------------- */
SELECT '=== 04a. Klucze obce na kluczowych tabelach ===' AS sekcja;
SELECT fk.name AS klucz_obcy,
       OBJECT_NAME(fk.parent_object_id)                             AS tabela,
       COL_NAME(fkc.parent_object_id, fkc.parent_column_id)         AS kolumna,
       OBJECT_NAME(fk.referenced_object_id)                         AS wskazuje_tabele,
       COL_NAME(fkc.referenced_object_id, fkc.referenced_column_id) AS wskazuje_kolumne
FROM sys.foreign_keys fk
JOIN sys.foreign_key_columns fkc ON fkc.constraint_object_id = fk.object_id
WHERE UPPER(OBJECT_NAME(fk.parent_object_id)) IN ('DEFINICJA_PRODUKTU', 'POZYCJA_ZAMOWIENIA')
   OR UPPER(OBJECT_NAME(fk.referenced_object_id)) = 'DEFINICJA_PRODUKTU'
   OR UPPER(OBJECT_NAME(fk.parent_object_id)) LIKE '%WARIANT%'
   OR UPPER(OBJECT_NAME(fk.referenced_object_id)) LIKE '%WARIANT%'
ORDER BY tabela, klucz_obcy;
GO

SELECT '=== 04b. Triggery na kluczowych tabelach ===' AS sekcja;
SELECT tr.name AS trigger_nazwa,
       OBJECT_NAME(tr.parent_id) AS tabela,
       tr.is_disabled AS wylaczony,
       CASE WHEN OBJECT_DEFINITION(tr.object_id) IS NULL THEN 'zaszyfrowany' ELSE 'jawny' END AS kod
FROM sys.triggers tr
WHERE tr.parent_class = 1
  AND (UPPER(OBJECT_NAME(tr.parent_id)) IN ('DEFINICJA_PRODUKTU', 'POZYCJA_ZAMOWIENIA', 'ZAMOWIENIE')
    OR UPPER(OBJECT_NAME(tr.parent_id)) LIKE '%WARIANT%'
    OR (UPPER(OBJECT_NAME(tr.parent_id)) LIKE '%ZLECEN%'
        AND UPPER(OBJECT_NAME(tr.parent_id)) NOT LIKE '%SERWIS%'))
ORDER BY tabela, trigger_nazwa;
GO

SELECT '=== 04c. Klucze glowne i indeksy unikalne ===' AS sekcja;
SELECT OBJECT_NAME(i.object_id) AS tabela,
       i.name AS indeks,
       i.is_primary_key AS klucz_glowny,
       ic.key_ordinal AS nr,
       COL_NAME(ic.object_id, ic.column_id) AS kolumna
FROM sys.indexes i
JOIN sys.index_columns ic ON ic.object_id = i.object_id AND ic.index_id = i.index_id
WHERE i.is_unique = 1
  AND ic.is_included_column = 0
  AND UPPER(OBJECT_NAME(i.object_id)) IN ('DEFINICJA_PRODUKTU', 'POZYCJA_ZAMOWIENIA', 'ZAMOWIENIE')
ORDER BY tabela, indeks, nr;
GO

/* --------------------------------------------------------------------------- */
SELECT '=== 05. Procedury WAPRO: definicje, warianty, zlecenia, pozycje zamowien (z parametrami) ===' AS sekcja;
SELECT p.name AS procedura,
       par.parameter_id AS nr,
       par.name AS parametr,
       TYPE_NAME(par.user_type_id) AS typ,
       par.max_length AS dlugosc,
       par.[precision] AS precyzja,
       par.[scale] AS skala,
       par.is_output AS wyjsciowy,
       CASE WHEN OBJECT_DEFINITION(p.object_id) IS NULL THEN 'zaszyfrowana' ELSE 'jawna' END AS kod
FROM sys.procedures p
LEFT JOIN sys.parameters par ON par.object_id = p.object_id
WHERE UPPER(p.name) LIKE '%WARIANT%'
   OR UPPER(p.name) LIKE '%DEFINICJ%PROD%'
   OR UPPER(p.name) LIKE '%SKLADNIK%'
   OR UPPER(p.name) LIKE '%ZLECEN%PROD%'
   OR UPPER(p.name) LIKE '%POZYCJ%ZAMOWIENIA%'
   OR UPPER(p.name) LIKE '%SUMUJZAMOWIENIE%'
   OR UPPER(p.name) LIKE 'MAGEXT%'
ORDER BY p.name, par.parameter_id;
GO

/* --------------------------------------------------------------------------- */
SELECT '=== 06. Rodzaje artykulow w kartotece ===' AS sekcja;
SELECT a.RODZAJ AS rodzaj, COUNT(*) AS ile
FROM ARTYKUL a
GROUP BY a.RODZAJ
ORDER BY a.RODZAJ;
GO

/* --------------------------------------------------------------------------- */
SELECT '=== 07. Wyrob testowy w kartotece ===' AS sekcja;
SELECT a.ID_ARTYKULU, a.ID_MAGAZYNU, a.INDEKS_KATALOGOWY, a.INDEKS_HANDLOWY, a.NAZWA, a.RODZAJ
FROM ARTYKUL a
CROSS JOIN #param p
WHERE a.INDEKS_KATALOGOWY = p.IndeksProduktu
   OR a.INDEKS_HANDLOWY = p.IndeksProduktu;
GO

/* --------------------------------------------------------------------------- */
SELECT '=== 08. Wiersze definicji wyrobu testowego (recznie zalozony wariant) ===' AS sekcja;
WITH prod AS (
    SELECT a.ID_ARTYKULU
    FROM ARTYKUL a
    CROSS JOIN #param p
    WHERE a.INDEKS_KATALOGOWY = p.IndeksProduktu
       OR a.INDEKS_HANDLOWY = p.IndeksProduktu
),
glowne AS (
    SELECT d.ID_DEFINICJI, d.ID_WARIANTU
    FROM DEFINICJA_PRODUKTU d
    WHERE d.ID_ARTYKULU IN (SELECT ID_ARTYKULU FROM prod)
)
SELECT d.*
FROM DEFINICJA_PRODUKTU d
WHERE d.ID_ARTYKULU IN (SELECT ID_ARTYKULU FROM prod)
   OR d.ID_WARIANTU IN (SELECT ID_DEFINICJI FROM glowne)
   OR d.ID_WARIANTU IN (SELECT ID_WARIANTU FROM glowne WHERE ID_WARIANTU IS NOT NULL)
ORDER BY d.ID_DEFINICJI;
GO

SELECT '=== 08b. Ostatnie 30 wierszy DEFINICJA_PRODUKTU (na wypadek pustej sekcji 08) ===' AS sekcja;
SELECT TOP 30 d.*
FROM DEFINICJA_PRODUKTU d
ORDER BY 1 DESC;
GO

/* --------------------------------------------------------------------------- */
SELECT '=== 09. Wiersze tabel wariantow dla wyrobu testowego (jesli takie tabele istnieja) ===' AS sekcja;
DECLARE @sql nvarchar(max), @schemat sysname, @tabela sysname;
DECLARE kursor CURSOR LOCAL FAST_FORWARD FOR
    SELECT DISTINCT c.TABLE_SCHEMA, c.TABLE_NAME
    FROM INFORMATION_SCHEMA.COLUMNS c
    JOIN INFORMATION_SCHEMA.TABLES t
      ON t.TABLE_SCHEMA = c.TABLE_SCHEMA AND t.TABLE_NAME = c.TABLE_NAME
    WHERE t.TABLE_TYPE = 'BASE TABLE'
      AND UPPER(c.TABLE_NAME) LIKE '%WARIANT%'
      AND UPPER(c.COLUMN_NAME) = 'ID_ARTYKULU';
OPEN kursor;
FETCH NEXT FROM kursor INTO @schemat, @tabela;
WHILE @@FETCH_STATUS = 0
BEGIN
    SET @sql = N'SELECT ''' + @tabela + N''' AS tabela, x.* FROM '
             + QUOTENAME(@schemat) + N'.' + QUOTENAME(@tabela) + N' x '
             + N'WHERE x.ID_ARTYKULU IN (SELECT a.ID_ARTYKULU FROM ARTYKUL a CROSS JOIN #param p '
             + N'WHERE a.INDEKS_KATALOGOWY = p.IndeksProduktu OR a.INDEKS_HANDLOWY = p.IndeksProduktu);';
    BEGIN TRY
        EXEC sp_executesql @sql;
    END TRY
    BEGIN CATCH
        SELECT @tabela AS tabela, ERROR_MESSAGE() AS blad;
    END CATCH;
    FETCH NEXT FROM kursor INTO @schemat, @tabela;
END;
CLOSE kursor;
DEALLOCATE kursor;
GO

/* --------------------------------------------------------------------------- */
SELECT '=== 10. Zamowienie testowe - naglowek ===' AS sekcja;
SELECT z.*
FROM ZAMOWIENIE z
CROSS JOIN #param p
WHERE z.NUMER LIKE '%' + p.NumerZO + '%'
   OR z.NR_ZAMOWIENIA_KLIENTA LIKE '%' + p.NumerZO + '%';
GO

/* --------------------------------------------------------------------------- */
SELECT '=== 11. Zamowienie testowe - pozycje w kolejnosci zapisu ===' AS sekcja;
SELECT pz.*,
       a.INDEKS_KATALOGOWY,
       a.INDEKS_HANDLOWY,
       a.NAZWA  AS nazwa_artykulu,
       a.RODZAJ AS rodzaj_artykulu
FROM POZYCJA_ZAMOWIENIA pz
JOIN ARTYKUL a ON a.ID_ARTYKULU = pz.ID_ARTYKULU
WHERE pz.ID_ZAMOWIENIA IN (
        SELECT z.ID_ZAMOWIENIA
        FROM ZAMOWIENIE z
        CROSS JOIN #param p
        WHERE z.NUMER LIKE '%' + p.NumerZO + '%'
           OR z.NR_ZAMOWIENIA_KLIENTA LIKE '%' + p.NumerZO + '%')
ORDER BY pz.ID_ZAMOWIENIA, pz.ID_POZYCJI_ZAMOWIENIA;
GO

/* --------------------------------------------------------------------------- */
SELECT '=== 12. Ostatnie wiersze tabel zlecen (po 5) - zeby zobaczyc zlecenie testowe ===' AS sekcja;
DECLARE @sql nvarchar(max), @schemat sysname, @tabela sysname;
DECLARE kursor CURSOR LOCAL FAST_FORWARD FOR
    SELECT t.TABLE_SCHEMA, t.TABLE_NAME
    FROM INFORMATION_SCHEMA.TABLES t
    WHERE t.TABLE_TYPE = 'BASE TABLE'
      AND UPPER(t.TABLE_NAME) LIKE '%ZLECEN%'
      AND UPPER(t.TABLE_NAME) NOT LIKE '%SERWIS%'
    ORDER BY t.TABLE_NAME;
OPEN kursor;
FETCH NEXT FROM kursor INTO @schemat, @tabela;
WHILE @@FETCH_STATUS = 0
BEGIN
    SET @sql = N'SELECT TOP 5 ''' + @tabela + N''' AS tabela, x.* FROM '
             + QUOTENAME(@schemat) + N'.' + QUOTENAME(@tabela) + N' x ORDER BY 2 DESC;';
    BEGIN TRY
        EXEC sp_executesql @sql;
    END TRY
    BEGIN CATCH
        SELECT @tabela AS tabela, ERROR_MESSAGE() AS blad;
    END CATCH;
    FETCH NEXT FROM kursor INTO @schemat, @tabela;
END;
CLOSE kursor;
DEALLOCATE kursor;
GO

/* --------------------------------------------------------------------------- */
SELECT '=== 13. Rejestr operacji dodatkowych (tabele MAGEXT / operacje dodatkowe), po 20 wierszy ===' AS sekcja;
DECLARE @sql nvarchar(max), @schemat sysname, @tabela sysname;
DECLARE kursor CURSOR LOCAL FAST_FORWARD FOR
    SELECT t.TABLE_SCHEMA, t.TABLE_NAME
    FROM INFORMATION_SCHEMA.TABLES t
    WHERE t.TABLE_TYPE = 'BASE TABLE'
      AND (UPPER(t.TABLE_NAME) LIKE '%MAGEXT%'
        OR UPPER(t.TABLE_NAME) LIKE '%OPERACJ%DODATK%')
    ORDER BY t.TABLE_NAME;
OPEN kursor;
FETCH NEXT FROM kursor INTO @schemat, @tabela;
WHILE @@FETCH_STATUS = 0
BEGIN
    SET @sql = N'SELECT TOP 20 ''' + @tabela + N''' AS tabela, x.* FROM '
             + QUOTENAME(@schemat) + N'.' + QUOTENAME(@tabela) + N' x ORDER BY 2 DESC;';
    BEGIN TRY
        EXEC sp_executesql @sql;
    END TRY
    BEGIN CATCH
        SELECT @tabela AS tabela, ERROR_MESSAGE() AS blad;
    END CATCH;
    FETCH NEXT FROM kursor INTO @schemat, @tabela;
END;
CLOSE kursor;
DEALLOCATE kursor;
GO

SELECT '=== KONIEC ===' AS sekcja;
GO
