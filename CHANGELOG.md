# Changelog

## [1.0.0] - 2026-12-17

### Přidáno
- Stavy převzaté ze snippetů (stejné slugy): `zabaleno`, `arrival-shipment`, `to_pick`, `vraceno-na-sklad`.
- E-maily `packed_order`, `on_the_road`, `ready_to_pick` (stejná ID) + nový `returned_order` (Vráceno na sklad, ve výchozím stavu vypnutý).
- Podpora Email Template Customizer (`viwec_accept_email_type`).
- Zaplacené stavy pro tržby/Analytics, hromadné akce, barvy, HPOS.
- Ochrana proti dvojitému odeslání při souběhu se starými snippety + upozornění v administraci.
- Instalace a aktualizace přes Bombora Manager (složka `bombora-order-statuses`, release se ZIPem a SHA-256).
