# ACME Facturation

Petite application de facturation d'ACME, dépôt d'essai de Darkmira Service :
des tickets y sont ouverts et l'enquête par IA y propose des correctifs.

- PHP 8.3, sans dépendance ni base de données.
- `index.php` : la situation au 08/12/2026, après l'import des relevés
  bancaires des 7 et 8 décembre (`data/`).
- `php tests/run.php` : les tests.

## Règles de gestion

- Une facture a au moins une ligne ; les montants sont en centimes.
- La TVA se calcule ligne par ligne, arrondie au centime le plus proche, puis
  s'additionne.
- Conditions de paiement : « 30 jours » (30 jours après l'émission), « fin de
  mois » (dernier jour du mois d'émission), « 30 jours fin de mois » (dernier
  jour du mois qui suit le mois d'émission).
- Une facture non réglée est en retard le lendemain de son échéance : le
  client peut encore payer le jour même.
- Import des relevés : un virement qui cite une facture (« FA-2026-0042 ») la
  règle ; un virement de 120,00 € sans facture est un abonnement, pour lequel
  une facture réglée est créée. Chaque relevé quotidien de la banque reprend
  les virements des deux jours précédents : un même virement (même
  identifiant de la banque) n'est traité qu'une fois.
