# Changelog

## [1.2.1] - 2026-12-30

### Změněno
- E-mail „Vráceno na sklad“: text, nadpis a předmět říkají, že se zásilka vrací (dřív, že už se vrátila). Stav se nastavuje, jakmile dopravce zahájí vracení. Upraveno ve všech jazycích.

## [1.2.0] - 2026-12-22

### Přidáno
- Překlady názvů stavů (vidí je zákazník v „Můj účet“), výchozích předmětů, nadpisů a textů e-mailů: DE, NL, SK, FR, IT, PL, EN (US/GB), RU. Texty jen pro administraci zůstávají česky.

## [1.1.0] - 2026-12-17

### Přidáno
- Stránka **WooCommerce → Stavy objednávek**: přehled všech stavů na webu (WooCommerce, základní Bombora, vlastní, z jiných pluginů) s počtem objednávek, odkazem na filtrovaný seznam, příznakem „zaplacený“ a napojeným e-mailem (zapnuto/vypnuto, odkaz do nastavení).
- Přidávání **vlastních stavů** z administrace: název, slug (automaticky z názvu, max. 17 znaků), pozice v seznamu, barvy štítku, „počítat jako zaplacený“, volitelně e-mail zákazníkovi.
- E-mail pro vlastní stav: ID `bombora_<slug>`, obecná šablona „Stav Vaší objednávky č. X se změnil na: …“, ve výchozím stavu vypnutý, podpora Email Template Customizer.
- Názvy vlastních stavů přeložitelné ve WPML → Překlad řetězců (doména `bombora-order-statuses`).

### Pojistky
- Slug se po vytvoření nemění; základní 4 stavy jsou zamčené (v kódu).
- Stav s objednávkami nejde smazat; smazáním se odstraní i nastavení jeho e-mailu.
- Kontrola kolizí slugu s WooCommerce, jinými pluginy a rezervovanými názvy.

## [1.0.0] - 2026-12-17

### Přidáno
- Stavy převzaté ze snippetů (stejné slugy): `zabaleno`, `arrival-shipment`, `to_pick`, `vraceno-na-sklad`.
- E-maily `packed_order`, `on_the_road`, `ready_to_pick` (stejná ID) + nový `returned_order` (Vráceno na sklad, ve výchozím stavu vypnutý).
- Podpora Email Template Customizer (`viwec_accept_email_type`).
- Zaplacené stavy pro tržby/Analytics, hromadné akce, barvy, HPOS.
- Ochrana proti dvojitému odeslání při souběhu se starými snippety + upozornění v administraci.
- Instalace a aktualizace přes Bombora Manager (složka `bombora-order-statuses`, release se ZIPem a SHA-256).
