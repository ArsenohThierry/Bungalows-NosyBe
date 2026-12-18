# Notes du binôme

**Binôme :** Prénom NOM (A) et Prénom NOM (B)
**Groupe / classe :**

## Répartition du travail

| Niveau | Personne A | Personne B |
|---|---|---|
| 1 | Validation de la demande (R1, R3, R4) | Disponibilité (R2) |
| 2 | Saisons, week-end, séjour minimal (R5 à R7) | Remises, taxe, acompte (R8 à R12) |
| 3 | Annulation (R13, R14) | Réservation sûre (R9, R15) |

## Architecture choisie

Classes créées dans `src/` et rôle de chacune (une ligne par classe).
| Classe | Rôle |
|---|---|
| `Validation.php` | Contrôle de la demande : bungalow existant, dates réelles, arrivée pas dans le passé, départ après l'arrivée, 30 nuits au plus, un adulte au moins, capacité (R1, R3, R4) |
| `Disponibilite.php` | Compte en SQL (paramètres liés) les réservations CONFIRMEE et les fermetures qui chevauchent la période (R2) ; peut ignorer une réservation précise |
| `Tarif.php` | Saison d'une nuit, majoration week-end, prix d'une nuit, séjour minimal (R5 à R7) |
| `CalculateurAvantages.php` | Remises (durée, fidélité), net, taxe de séjour, total, acompte (R8 à R12) |
| `ReservationSecurisee.php` | Refait les contrôles et le devis, puis enregistre la réservation dans une transaction `BEGIN IMMEDIATE` (R9, R15) |
| `Annulation.php` | Pourcentage de pénalité selon les jours restants et la saison d'arrivée, pénalité, remboursement, reste dû, suppression logique (R13, R14) |

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | R2 | Arrivée le jour d'un départ (Ylang 16 → 18 janv. après le séjour 14 → 16) | Accepté : le jour du départ n'est pas une nuit, comparaisons strictes `<` et `>` | Jeu d'essai du niveau 1 : accepté ; 14 → 16 et 13 → 15 : refusés |
| 2 | R3 | 5 enfants + 2 adultes en Vanille (4 places) | Enfants arrondis au supérieur : 5 enfants = 3 places, donc 5 places pour 4 : refus | Jeu d'essai : Vanille 2/4 accepté, 2/5 refusé |
| 3 | R1 | 30 février et `2027-2-5` | Date invalide : ce refus s'affiche seul, sans autre contrôle | `curl` sur `/devis`, le champ date du navigateur empêche cette saisie |
| 4 | R7 | Séjour commençant le 2 janvier (haute saison, mais hors 24 déc. au 1er janv.) | Minimum 3 nuits (haute saison), pas 5 | Test de `Tarif::sejourMinimal` ; 24 → 27 déc. refusé (5 nuits) ; 14 → 16 juil. refusé (3 nuits) |
| 5 | R5 | Bornes des saisons : 5 et 6 janvier, 14 et 15 déc., 15 et 16 sept., 14 et 15 juil. | Bornes incluses dans la saison indiquée ; comparaison sur « MM-JJ » | 30 vérifications de `Tarif::saison` et des prix (exemples A à H du sujet) |
| 6 | R13, R14 | Arrivée le 14 juil. (moyenne) ou le 15 juil. (haute), annulée 13 jours avant | Seule la nuit d'arrivée décide de la saison : 30 % puis 70 % | Tests de `Annulation::pourcentage` ; annulation Vanille 10 → 15 août 2027 aux 4 dates du sujet |
| 7 | R11 | Séjour de 14 nuits | Taxe comptée sur 7 nuits seulement (28 000 Ar pour 2 adultes) | Exemple F du sujet |
| 8 | R12 | Arrivée dans moins de 7 jours | Acompte = net entier (exemple G) | Date du jour simulée au 2027-02-26 |
| 9 | R13 | Annulation à la date du départ ou après, ou déjà annulée | Refus (séjour terminé, déjà annulée) ; une réservation annulée ne bloque plus le bungalow | Essais d'annulation ; recréation de la même réservation acceptée |

## Table de décision de l'annulation
 
Haute saison = la **nuit d'arrivée** est à 150 % (R14). Les seuils sont alors doublés. Pénalité en pourcentage du net, arrondie à l'ariary le plus proche (0,5 vers le haut).
`remboursement = max(0, versé − pénalité)` ; `reste dû = max(0, pénalité − versé)`.
 
| Jours avant l'arrivée | Hors haute saison | Haute saison |
|---|---|---|
| 14 ou plus (28 ou plus en haute saison) | 0 % | 0 % |
| 7 à 13 (14 à 27) | 30 % | 30 % |
| 2 à 6 (4 à 13) | 70 % | 70 % |
| 0 ou 1 (0 à 3), ou arrivée dépassée | 100 % | 100 % |

## Réponses aux questions

1. arrivée1 < départ2 ET départ1 > arrivée2
2. La dsiponibilite accepte le meme jour car si un client part le matin , un autre peut arriver plus tard le meme jour 
3. non applicable (R9) : la remise de fidelite n'existe pas pour ce sejour car sa condition n est juste pas remplie et non cumulable (R10) veut dire que 2 ou plusieurs remises se chevauchent et on garde la plus forte 
4. la taxe est 28.000 Ar car elle est comptee sur les 7 premieres nuits seulement  : 2000Ar x 2 adultes  x 7 nuits 
5. Parce que la saison haut double pe pourcentage , seul le seuil d arrivee decide
6. un DELETE supprimerait la reservation et tout les informations avec : l'argent qui reste a lui payer et la daate d annulation 
7. BEGIN IMMEDIATE verouille dès le début de la transaction, avant la vérification. Un seul client à la fois peut donc faire « vérifier + insérer ». Le second attend la fin du premier, et quand il vérifie, il voit déjà la réservation enregistrée et est directement refusée
## Bogue le plus instructif

Cinq lignes : le symptôme, la cause, la correction.
1. Unknown Class ...
2. oublie de metrre use
3. ajout de use au debut du fichier
4. Instructif car l erreur est bien claire ce qui nous a fait gagner du temps a debug 