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
        // TODO 1. Controlla la richiesta e, se valida, registrala in memoria.
        return 0;
    }

    // Restituisce true se ha cancellato la prenotazione, false se l'ID è assente.
    // Gli ID delle altre prenotazioni restano invariati. Gli ID cancellati restano inutilizzati.
    public function cancellaPrenotazione(int $idPrenotazione): bool
    {
        // TODO 2. Rimuovi dall'elenco la prenotazione con questo ID.
        return false;
    }
}
