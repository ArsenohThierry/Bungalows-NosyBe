# Journal de bord individuel

**Nom et prénom :** TONDRA Hanaa
**Numéro étudiant :** ETU004273
**Binôme avec :** RATANDRA Thierry Arsenoh (ETU004031)

## Mode d'emploi

1. Copiez ce modèle sous le nom `journal-ETU` suivi de **votre** numéro, par exemple `journal/journal-ETU1234.md`. Chaque personne du binôme tient **son propre** journal : deux fichiers, aucun conflit à la fusion.
2. Remplissez-le **au fil du travail**, une ligne par commit important (au moins un par tâche, et un par relecture croisée).
3. Le hash s'obtient avec `git log --oneline` : recopiez les 7 premiers caractères du commit qui contient le travail décrit. Il n'est connu qu'après le commit : ajoutez-le au journal, puis validez le journal dans le commit suivant.
4. Validez et poussez le fichier avec le reste (`git push`) : il fait partie du dépôt public.

Messages de commit : une phrase courte en français, à l'infinitif ou au nom. Exemple : `Ajout du contrôle de capacité`.

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 1 | 18-12-2026 12h40 | 1 | Disponibilité (R2) : détection des chevauchements réservations/fermetures et option d’ignorer une réservation | 9ae994c et 5f79f76| Arrivée le jour d’un départ : libre ; une nuit commune : occupé ; fermeture : occupé ; réservation annulée : ignorée | Vérifié en SQLite |
| 2 | 18-12-2026 13h54 | 2 | Remises, taxe et acompte (R8 à R12), à partir des sorties de `Tarif` fournies par SEnoh | b7359b6 | Cas B, D, E et G ; arrivée exactement à 7 jours : acompte de 30 % arrondi au millier supérieur | Adapté à nuits, prixNuits et aUneNuitHauteSaison. Vérifié manuellement avec sqlite |
| 3 | 18-12-2026 15h19 | 3 | Réservation sûre (R15) : nouvelle vérification et insertion sous BEGIN IMMEDIATE | a321385 | Réservation Vanille 8–15 février enregistrée une fois ; répétition refusée. php concurrence.php montre le doublon sans verrou et le refus avec verrou. | Les chemins succès, refus et exception ferment la transaction. La route /reserver reprend les règles du devis et enregistre l’acompte. |

## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | 4dfb9d1 | une arrivée le jour du départ reste possible. Rien à corriger. | -  |
| 2 | 7f9cb00 | le devis et les remises sont faciles à comprendre. Rien à corriger. | - |
| 3 | | | |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | 5f79f76 |
| 2 | `niveau-2` | b7359b6 |
| 3 | `niveau-3` | 5e7d0b4 |
