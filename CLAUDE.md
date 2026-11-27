# Projekt: Wetterwarnungen vom DWD (WoltLab Suite 6.2 Plugin)

## Kontext

Bestehendes WSC-6.2-Plugin. Liefert Wetterwarnungen des DWD für ganz Deutschland,
inkl. Graslandfeuerindex und Waldbrand-Gefahrenindex. Regionale Filterung,
Boxen-Integration, mehrsprachig (DE/EN).

## Referenzen

- WCF-Framework: `/raw/WCF-6.2/`

Bei Unsicherheit zu WCF-APIs immer zuerst im Framework-Pfad nachsehen,
nicht raten.

## PHP

- Minimum: PHP 8.1.2 (Mindestanforderung von WoltLab Suite 6.2). Code muss
  bis einschließlich PHP 8.4 fehlerfrei laufen.
- PHP-8.1-Features sind erlaubt und erwünscht: `readonly`-Properties, Enums,
  First-class callable syntax, `new` in Initialisierern. `#[\Override]` ist
  ebenfalls erlaubt, da PHP 8.1 unbekannte Attribute ignoriert.
- Nicht erlaubt, da erst ab PHP 8.2/8.3 verfügbar (Parse-Error unter 8.1):
  `readonly` auf Klassenebene, typed class constants, DNF-Typen, eigenständige
  `true`/`false`/`null`-Typen, Konstanten in Traits sowie Funktionen wie
  `json_validate()` oder `mb_str_pad()`.
- PHPStan Level 6 muss ohne Fehler bestehen – bei jeder Änderung beachten.
  `phpstan.neon` prüft gegen PHP 8.1 als Minimum (`phpVersion.min: 80102`).
- Formulare: `FormBuilder` verwenden, kein manuelles Formularhandling.
- Tabellarische ACP-Ansichten: `Grid Views` oder `List Views`, keine
  Legacy-`*List`-Klassen ohne Grund.
- Caching: neue Eager-Cache-Mechanik nutzen. Kein Redis.
- Kein toter/auskommentierter Code, keine Legacy-Kompatibilitätsschichten
  für PHP < 8.1.

## JavaScript / Frontend

- Natives, modernes TypeScript/JavaScript (ES6+).
- Kein jQuery. Vanilla-JS oder WSC-Core-Komponenten verwenden.
- Bestehende Core-Module (z. B. `WoltLabSuite/Core/...`) statt eigener
  Reimplementierungen nutzen, wo vorhanden.

## Code-Stil

- Konsistent mit bestehendem WCF-Coding-Style (PSR-12 als Basis, WCF-Konventionen
  wo abweichend haben Vorrang).
- Sprechende Namen, kurze Methoden, keine God-Classes.
- Kommentare nur wo Logik nicht selbsterklärend ist.

## Vorgehen bei Änderungen

- Vor Implementierung: kurz prüfen, ob es bereits eine passende WCF-Klasse/API gibt.
- Änderungen minimal und fokussiert halten, keine ungefragten Refactorings.
- Sprachvariablen (DE/EN) bei neuen UI-Texten immer in beiden Sprachdateien pflegen.
- Bei Unklarheiten zur Anforderung nachfragen statt zu raten.
