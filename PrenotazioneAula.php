<?php
declare(strict_types=1);

// Blue Team. Completate i due metodi con TODO, mantenendo nomi e parametri.
// Chiedete al docente di chiarire le regole dubbie e condividetele con il Red Team.
class PrenotazioneAula
{
    // La chiave di ogni elemento è il suo ID.
    private array $aule = [
        1 => ['nome' => 'Aula A',      'capienza' => 20],
        2 => ['nome' => 'Aula B',      'capienza' => 30],
        3 => ['nome' => 'Laboratorio', 'capienza' => 15],
        4 => ['nome' => 'Aula magna',  'capienza' => 100],
    ];

    private array $docenti = [
        1 => 'Mario Rossi',
        2 => 'Anna Bianchi',
        3 => 'Luca Verdi',
    ];

    // Ogni nuovo oggetto parte con l'elenco vuoto e il primo ID disponibile.
    private array $prenotazioni = [];
    private int $prossimoId = 1;

    public function elencaAule(): array
    {
        return $this->aule;
    }

    public function elencaDocenti(): array
    {
        return $this->docenti;
    }

    // Restituisce le prenotazioni attive in ordine di inserimento.
    // La chiave è l'ID della prenotazione. I campi hanno i nomi dei sei parametri.
    public function elencaPrenotazioni(): array
    {
        return $this->prenotazioni;
    }

    // Data in formato AAAA-MM-GG. Orari in formato HH:MM, su 24 ore.
    // Se accettata, salva la prenotazione e restituisce il suo ID (1, 2, 3...).
    // Se rifiutata, restituisce 0 senza modificare i dati o il prossimo ID.
    // Il registro può contenere fino a 100 prenotazioni attive.
    public function prenotaAula(
        int $idDocente,
        int $idAula,
        string $data,
        string $oraInizio,
        string $oraFine,
        int $numeroStudenti
    ): int {
        // 1. Controllo esistenza del docente
        if (!isset($this->docenti[$idDocente])) {
            return 0;
        }

        // 2. Controllo esistenza dell'aula
        if (!isset($this->aule[$idAula])) {
            return 0;
        }

        // 3. Controllo numero di studenti
        if ($numeroStudenti <= 0) {
            return 0;
        }

        // 4. Controllo capienza dell'aula
        if ($numeroStudenti > $this->aule[$idAula]['capienza']) {
            return 0;
        }

        // 5. Controllo limite massimo di prenotazioni
        if (count($this->prenotazioni) >= 100) {
            return 0;
        }

        // 6. Controllo formato della data AAAA-MM-GG
        if (!preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D', $data)) {
            return 0;
        }

        // 7. Controllo esistenza reale della data
        [$anno, $mese, $giorno] = explode('-', $data);

        if (!checkdate((int)$mese, (int)$giorno, (int)$anno)) {
            return 0;
        }

        // 8. Controllo formato e validità degli orari
        $formatoOra = '/^([01][0-9]|2[0-3]):[0-5][0-9]$/D';

        if (!preg_match($formatoOra, $oraInizio) ||
            !preg_match($formatoOra, $oraFine)) {
            return 0;
        }

        // 9. Controllo ordine degli orari
        if ($oraInizio >= $oraFine) {
            return 0;
        }

        // 9.1 Controllo orario di apertura e chiusura della scuola
        if ($oraInizio < '08:00' || $oraFine > '20:00') {
            return 0;
        }

        // 9.2 Controllo durata multipla di 60 minuti
        if (substr($oraInizio, 3) !== substr($oraFine, 3)) {
            return 0;
        }

        // 9.3 Controllo data e ora corrente
        $adesso = new DateTimeImmutable('now', new DateTimeZone('Europe/Rome'));

        if ($data . ' ' . $oraInizio < $adesso->format('Y-m-d H:i')) {
            return 0;
        }

        // 10. Controllo delle sovrapposizioni
        foreach ($this->prenotazioni as $prenotazione) {

            // Consideriamo solo le prenotazioni dello stesso giorno
            if ($prenotazione['data'] !== $data) {
                continue;
            }

            // Verifichiamo se gli orari si sovrappongono
            $sovrapposte = $oraInizio < $prenotazione['oraFine']
                        && $oraFine > $prenotazione['oraInizio'];

            // Verifichiamo aula e docente
            $stessaAula = $idAula === $prenotazione['idAula'];
            $stessoDocente = $idDocente === $prenotazione['idDocente'];

            // Rifiutiamo la prenotazione in caso di conflitto
            if ($sovrapposte && ($stessaAula || $stessoDocente)) {
                return 0;
            }
        }

        // 11. Assegnazione dell'ID
        $id = $this->prossimoId;

        // 12. Salvataggio della prenotazione
        $this->prenotazioni[$id] = [
            'idDocente' => $idDocente,
            'idAula' => $idAula,
            'data' => $data,
            'oraInizio' => $oraInizio,
            'oraFine' => $oraFine,
            'numeroStudenti' => $numeroStudenti
        ];

        // 13. Incremento dell'ID per la prossima prenotazione
        $this->prossimoId++;

        // 14. Restituzione dell'ID della prenotazione
        return $id;
    }

    // Restituisce true se ha cancellato la prenotazione, false se l'ID è assente.
    // Gli ID delle altre prenotazioni restano invariati. Gli ID cancellati restano inutilizzati.
    public function cancellaPrenotazione(int $idPrenotazione): bool
    {
        // Controllo se la prenotazione esiste
        if (!isset($this->prenotazioni[$idPrenotazione])) {
            return false;
        }

        // Eliminazione della prenotazione
        unset($this->prenotazioni[$idPrenotazione]);

        // Conferma della cancellazione
        return true;
    }
}
