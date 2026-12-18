-- Bonus B : la base se défend elle-même.
--
-- Refuse toute réservation CONFIRMEE qui chevaucherait une autre réservation
-- CONFIRMEE du même bungalow, même si l'INSERT est écrit à la main ou vient
-- d'un autre programme que l'application.
--
-- Utilisation :
--   sqlite3 data/bungalows.sqlite < bonus-declencheur.sql
--
-- Deux périodes se chevauchent si : arrivee < autre.depart ET depart > autre.arrivee.

CREATE TRIGGER reservation_chevauchement_insert
BEFORE INSERT ON reservation
WHEN NEW.statut = 'CONFIRMEE'
BEGIN
    SELECT RAISE(ABORT, 'CHEVAUCHEMENT')
     WHERE EXISTS (
        SELECT 1
          FROM reservation r
         WHERE r.id_bungalow = NEW.id_bungalow
           AND r.statut = 'CONFIRMEE'
           AND r.arrivee < NEW.depart
           AND r.depart  > NEW.arrivee
    );
END;

-- Même contrôle lorsqu'une réservation existante est modifiée (dates,
-- bungalow ou passage de ANNULEE à CONFIRMEE).
CREATE TRIGGER reservation_chevauchement_update
BEFORE UPDATE OF id_bungalow, arrivee, depart, statut ON reservation
WHEN NEW.statut = 'CONFIRMEE'
BEGIN
    SELECT RAISE(ABORT, 'CHEVAUCHEMENT')
     WHERE EXISTS (
        SELECT 1
          FROM reservation r
         WHERE r.id <> NEW.id
           AND r.id_bungalow = NEW.id_bungalow
           AND r.statut = 'CONFIRMEE'
           AND r.arrivee < NEW.depart
           AND r.depart  > NEW.arrivee
    );
END;
