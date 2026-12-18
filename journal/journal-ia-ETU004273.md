# Journal d'usage de l'IA individuel

**Nom et prénom :** TONDRA Hanaa
**Numéro étudiant :** ETU004273
**Binôme avec :** RATANDRA Thierry Arsenoh (ETU004031)

## Règle

L'usage d'un assistant IA est **autorisé, à condition de le déclarer** dans ce journal. Vous restez responsable du code livré : vous devez pouvoir l'expliquer et le modifier en séance.

À déclarer : chaque échange qui a influencé le code, les jeux d'essai, la table de décision, les notes ou les réponses aux questions. Une ligne par échange important (pas par message). Si vous n'avez pas utilisé d'IA, écrivez-le en une phrase dans la section « Journal ».

## Mode d'emploi

Copiez ce modèle sous le nom `journal-ia-ETU` suivi de **votre** numéro, par exemple `journal/journal-ia-ETU1234.md`. Chaque personne du binôme tient son propre fichier. Validez-le et poussez-le avec le reste (`git push`) : il fait partie du dépôt public.

## Journal

| N° | Heure | Outil et modèle | Demande (résumé en une phrase) | Réponse : gardée, modifiée ou rejetée | Vos modifications | Vérification faite (jeu d'essai, relecture) | Hash du commit |
|---|---|---|---|---|---|---|---|
| 1 | 12h10 | Claude AI | Corriger la requête de la fonction `compterConflits` | Gardée | — | Jeu d’essai R2 | 9ae994c et 5f79f76 |
| 2 | 13h54 | Claude AI - Codex | correction de la fonction calculer pour le calcul d'avantages - adapter CalculateurAvantages a Tarif.php - les requetes pour les verifications manuels dans sqlite - CalculateurAvantagesTest.php | gardée et adaptée à la signature fournie par Senoh | CalculateurAvantages reçoit les nuits, le tableau date-prix et le booléen haute saison calculé par Tarif | Cas B, D, E, G et seuil exact de 7 jours vérifiés manuellement avec SQLite | b7359b6 |
| 3 | 15h19 | Claude AI - Codex | Correction fonction reserver - ReservationSecuriseeTest.php  | Gardee  | - | Réservation suivie d’un doublon refusé ; `php concurrence.php` : sans verrou deux insertions passent, avec verrou la seconde est refusée | a321385 |

## Bilan personnel (trois à cinq lignes)

1. Un cas où l'IA s'est trompée, et comment vous l'avez repéré :
2. Une chose comprise grâce à elle :
3. Une règle (R1 à R15) que vous savez maintenant expliquer sans elle :

## Déclaration

- [x] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [x] Je peux expliquer l'ensemble du code livré.
