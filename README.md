# Bombora Order Statuses – nestandardní stavy objednávek (WooCommerce)

Plugin nahrazuje snippety z Code Snippets na zgruzie.cz. **Slugy stavů a ID e-mailů jsou stejné jako ve snippetech.** Staré objednávky si proto stav ponechají a nastavení e-mailů ve WooCommerce i šablony v Email Template Customizeru zůstanou zachované.

## Stavy

| Slug (DB)             | Název v administraci | Zaplacený* | E-mail zákazníkovi (ID) | Výchozí stav e-mailu |
|-----------------------|----------------------|------------|-------------------------|----------------------|
| `wc-zabaleno`         | Zabaleno             | ano        | `packed_order`          | zapnuto              |
| `wc-arrival-shipment` | Na cestě             | ano        | `on_the_road`           | zapnuto              |
| `wc-to_pick`          | K vyzvednutí         | ano        | `ready_to_pick`         | zapnuto              |
| `wc-vraceno-na-sklad` | Vráceno na sklad     | ne         | `returned_order` (nový) | **vypnuto**          |

\* Objednávky v zaplacených stavech se započítávají do tržeb, Analytics a `$order->is_paid()` (filtr `woocommerce_order_is_paid_statuses`).

Plugin dále zajišťuje:
- pořadí stavů v rozbalovacím seznamu (za „Zpracovává se“, resp. „Vráceno na sklad“ za „Dokončeno“),
- hromadné akce „Změnit stav na: …“ (HPOS i starý seznam objednávek),
- barvy stavů v seznamu objednávek,
- deklaraci kompatibility s HPOS.

## Správa stavů (WooCommerce → Stavy objednávek)

- **Přehled:** všechny stavy na webu v pořadí, počet objednávek (odkaz na filtrovaný seznam), zaplacený ano/ne, napojený e-mail a jeho stav, typ (WooCommerce / Základní Bombora / Vlastní / Jiný plugin).
- **Přidat stav:** název, slug (nepovinný, jinak z názvu; a–z, 0–9, pomlčka, max. 17 znaků), pozice „za stavem…“, barvy, zaplacený, e-mail zákazníkovi.
- Vlastní stavy jsou uložené v DB webu (option `bombora_so_custom_statuses`), každý e-shop má své. Základní 4 stavy jsou v kódu a nejdou upravit ani smazat.
- Stav s objednávkami nejde smazat. Objednávky nejdřív přesuňte (pozor: hromadná změna stavu odešle zákazníkům e-maily cílového stavu, pokud jsou zapnuté).
- E-mail vlastního stavu: ID `bombora_<slug>` (pomlčky → podtržítka), výchozí stav **vypnuto**. Vlastní text přes Email Template Customizer nebo soubor `{child-theme}/woocommerce/emails/bombora_<slug>.php`.
- Konvence pro nové stavy: slug česky bez diakritiky s pomlčkami (`ceka-na-platbu`, `doruceno`).

## E-maily

- Nastavují se ve **WooCommerce → Nastavení → E-maily** (předmět, nadpis, doplňující text, zapnutí/vypnutí).
- **Email Template Customizer (VillaTheme):** všechna 4 ID se přidávají přes filtr `viwec_accept_email_type`. Nový e-mail „Vráceno na sklad“ se objeví v seznamu typů šablon (`returned_order`) a stačí mu vytvořit šablonu.
- Výchozí šablony jsou v `templates/emails/`. Pokud v child šabloně existuje `woocommerce/emails/{id}.php` (bricks-child má `packed_order.php`, `on_the_road.php` a `ready_to_pick.php`), použije se soubor z šablony. Jakmile e-mail má šablonu v Email Template Customizeru, použije se ta.
- Texty jsou přeložitelné (text domain `stavy-objednavek`) přes WPML → Překlad řetězců.

## Instalace

**Bombora → Moduly → Bombora Order Statuses → Instalovat → Aktivovat** (vyžaduje Bombora Manager ≥ 1.5.1). Složka pluginu: `bombora-order-statuses`.

## Vydání nové verze
1. Zvýšit verzi v hlavičce `bombora-order-statuses.php` i v konstantě `BOMBORA_SO_VERSION`.
2. Doplnit `CHANGELOG.md` (sekce `## [X.Y.Z]`).
3. Push do `main` → GitHub Action vytvoří Release `vX.Y.Z` s `bombora-order-statuses.zip` + `.sha256`. Weby aktualizaci uvidí v Bombora → Moduly.

Repo musí zůstat **veřejné** (nebo musí být na webu `BOMBORA_GITHUB_TOKEN`), jinak ho Manager nestáhne.

## Migrace ze snippetů (zgruzie.cz)

1. Nainstaluj a aktivuj modul přes Bombora Manager. Se snippety může běžet souběžně: plugin nezaregistruje e-mail, který už registruje snippet, takže nic nepřijde dvakrát.
2. V Code Snippets deaktivuj:
   - Order status - Zabaleno
   - Order status - Na ceste
   - Order status - PickUp [Zasilkovna]
   - Order status - Vráceno na sklad
   - E-mails GENERAL (new status)
3. **Nevypínej** „Email Templates - add statuses“, protože obsahuje i e-maily věrnostního programu a WPify. Lze z něj jen smazat 3 řádky `ready_to_pick`, `packed_order` a `on_the_road`.
4. Zkontroluj seznam objednávek: staré objednávky musí mít stav dál.
5. Ve WooCommerce → E-maily zapni a nastav „Vráceno na sklad“, pokud ho chceš posílat.
6. Soubory `bricks-child/inc/WcEmail*.php` už nejsou potřeba (šablony `woocommerce/emails/*.php` v child šabloně dál slouží jako přepis vzhledu).

Dokud běží některý ze starých snippetů, plugin to v administraci hlásí.

## Pro ostatní pluginy (Flash Services)

- `defined( 'BOMBORA_SO_VERSION' )`: kontrola, že je plugin aktivní,
- `bombora_so_is_custom_status( $status )`,
- `bombora_so_get_statuses()` + filtr `bombora_order_statuses`,
- akce `bombora_order_statuses_loaded`.

> ⚠️ Při deaktivaci pluginu zmizí objednávky ve vlastních stavech ze seznamu (data zůstávají v DB). Před vypnutím přepni ručně jiný mechanismus registrace stavů.
