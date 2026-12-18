<?php

declare(strict_types=1);

test('Il registro parte senza prenotazioni', function () {
    // Arrange
    $registro = new PrenotazioneAula();

    // Act
    $prenotazioni = $registro->elencaPrenotazioni();

    // Assert
    expect($prenotazioni)->toBe([]);
});

test('La prima prenotazione valida viene salvata con ID 1', function () {
    // Arrange
    $registro = new PrenotazioneAula();

    // Act
    $id = $registro->prenotaAula(
        idDocente: 1,
        idAula: 1,
        data: '2027-01-18',
        oraInizio: '10:00',
        oraFine: '11:00',
        numeroStudenti: 18
    );

    // Assert
    expect($id)->toBe(1);
    expect($registro->elencaPrenotazioni())->toHaveCount(1)->toHaveKey($id);
});

test('La cancellazione rimuove la prenotazione dal registro', function () {
    // Arrange
    $registro = new PrenotazioneAula();
    $id = $registro->prenotaAula(
        idDocente: 1,
        idAula: 1,
        data: '2027-01-18',
        oraInizio: '10:00',
        oraFine: '11:00',
        numeroStudenti: 18
    );

    // Act
    $cancellata = $registro->cancellaPrenotazione($id);

    // Assert
    expect($id)->toBeGreaterThan(0);
    expect($cancellata)->toBeTrue();
    expect($registro->elencaPrenotazioni())->toBe([]);
});

function creaRichiesta(array $modifiche = []): array
{
    return array_replace([
        'idDocente' => 1,
        'idAula' => 1,
        'data' => date('Y-m-d', strtotime('tomorrow')),
        'oraInizio' => '10:00',
        'oraFine' => '11:00',
        'numeroStudenti' => 12,
    ], $modifiche);
}

test('Salva correttamente tutti i dati della prenotazione', function () {
    // Arrange
    $registro = new PrenotazioneAula();

    $dati = creaRichiesta([
        'idDocente' => 3,
        'idAula' => 2,
        'oraInizio' => '14:15',
        'oraFine' => '16:30',
        'numeroStudenti' => 23,
    ]);

    // Act
    $id = $registro->prenotaAula(...$dati);
    $prenotazioni = $registro->elencaPrenotazioni();

    // Assert
    expect($id)->toBe(1);
    expect($prenotazioni)->toHaveCount(1);
    expect($prenotazioni)->toHaveKey($id);
    expect($prenotazioni[$id])->toHaveCount(6);

    foreach ($dati as $campo => $valore) {
        expect($prenotazioni[$id])->toHaveKey($campo);
        expect($prenotazioni[$id][$campo])->toBe($valore);
    }
})->group('traccia');

test('Assegna ID progressivi a tre prenotazioni valide', function () {
    // Arrange
    $registro = new PrenotazioneAula();

    $prima = creaRichiesta();
    $seconda = creaRichiesta([
        'data' => date('Y-m-d', strtotime('+2 days')),
    ]);
    $terza = creaRichiesta([
        'data' => date('Y-m-d', strtotime('+3 days')),
    ]);

    // Act
    $id1 = $registro->prenotaAula(...$prima);
    $id2 = $registro->prenotaAula(...$seconda);
    $id3 = $registro->prenotaAula(...$terza);
    $prenotazioni = $registro->elencaPrenotazioni();

    // Assert
    expect($id1)->toBe(1);
    expect($id2)->toBe(2);
    expect($id3)->toBe(3);
    expect($prenotazioni)->toHaveCount(3);
    expect(array_keys($prenotazioni))->toBe([1, 2, 3]);
})->group('traccia');

test('Mantiene l’ordine di inserimento anche con date invertite', function () {
    // Arrange
    $registro = new PrenotazioneAula();

    $prima = creaRichiesta([
        'data' => date('Y-m-d', strtotime('+3 days')),
    ]);

    $seconda = creaRichiesta([
        'data' => date('Y-m-d', strtotime('+2 days')),
    ]);

    $terza = creaRichiesta();

    // Act
    $id1 = $registro->prenotaAula(...$prima);
    $id2 = $registro->prenotaAula(...$seconda);
    $id3 = $registro->prenotaAula(...$terza);
    $prenotazioni = $registro->elencaPrenotazioni();

    // Assert
    expect([$id1, $id2, $id3])->toBe([1, 2, 3]);
    expect(array_keys($prenotazioni))->toBe([1, 2, 3]);
    expect($prenotazioni[1]['data'])->toBe($prima['data']);
    expect($prenotazioni[2]['data'])->toBe($seconda['data']);
    expect($prenotazioni[3]['data'])->toBe($terza['data']);
})->group('traccia');

test('Una nuova prenotazione non modifica quelle precedenti', function () {
    // Arrange
    $registro = new PrenotazioneAula();

    $id1 = $registro->prenotaAula(...creaRichiesta());
    $prima = $registro->elencaPrenotazioni();

    $dati = creaRichiesta([
        'data' => date('Y-m-d', strtotime('+2 days')),
        'idDocente' => 2,
        'idAula' => 3,
    ]);

    // Act
    $id2 = $registro->prenotaAula(...$dati);
    $dopo = $registro->elencaPrenotazioni();

    // Assert
    expect($id1)->toBe(1);
    expect($id2)->toBe(2);
    expect($dopo)->toHaveCount(2);
    expect($dopo[1])->toBe($prima[1]);
})->group('traccia');

test('Consultare ripetutamente il registro non modifica i dati', function () {
    // Arrange
    $registro = new PrenotazioneAula();
    $id = $registro->prenotaAula(...creaRichiesta());

    // Act
    $prima = $registro->elencaPrenotazioni();
    $seconda = $registro->elencaPrenotazioni();
    $terza = $registro->elencaPrenotazioni();

    // Assert
    expect($id)->toBe(1);
    expect($prima)->toHaveCount(1);
    expect($seconda)->toBe($prima);
    expect($terza)->toBe($prima);
})->group('traccia');

test('Due registri mantengono dati e contatori indipendenti', function () {
    // Arrange
    $registroA = new PrenotazioneAula();
    $registroB = new PrenotazioneAula();
    $dati = creaRichiesta();

    // Act
    $idA = $registroA->prenotaAula(...$dati);
    $registroBPrima = $registroB->elencaPrenotazioni();

    $idB = $registroB->prenotaAula(...$dati);

    $cancellata = $registroA->cancellaPrenotazione($idA);

    $prenotazioniA = $registroA->elencaPrenotazioni();
    $prenotazioniB = $registroB->elencaPrenotazioni();

    // Assert
    expect($idA)->toBe(1);
    expect($idB)->toBe(1);
    expect($registroBPrima)->toBe([]);
    expect($cancellata)->toBeTrue();
    expect($prenotazioniA)->toBe([]);
    expect($prenotazioniB)->toHaveCount(1);
    expect($prenotazioniB)->toHaveKey(1);
})->group('traccia');

test('Rifiuta una cancellazione su registro vuoto', function (int $id) {
    // Arrange
    $registro = new PrenotazioneAula();

    // Act
    $cancellata = $registro->cancellaPrenotazione($id);

    // Assert
    expect($cancellata)->toBeFalse();
    expect($registro->elencaPrenotazioni())->toBe([]);
})->with([
    0,
    -1,
    1,
    999,
    PHP_INT_MIN,
    PHP_INT_MAX,
])->group('traccia');

test('Cancellare un ID inesistente lascia invariato il registro', function (int $id) {
    // Arrange
    $registro = new PrenotazioneAula();

    $idValido = $registro->prenotaAula(...creaRichiesta());
    $prima = $registro->elencaPrenotazioni();

    // Act
    $cancellata = $registro->cancellaPrenotazione($id);
    $dopo = $registro->elencaPrenotazioni();

    // Assert
    expect($idValido)->toBe(1);
    expect($cancellata)->toBeFalse();
    expect($dopo)->toBe($prima);
})->with([
    0,
    -1,
    2,
    999,
    PHP_INT_MIN,
    PHP_INT_MAX,
])->group('traccia');

test('Non permette di cancellare due volte la stessa prenotazione', function () {
    // Arrange
    $registro = new PrenotazioneAula();
    $id = $registro->prenotaAula(...creaRichiesta());

    // Act
    $primaCancellazione = $registro->cancellaPrenotazione($id);
    $secondaCancellazione = $registro->cancellaPrenotazione($id);

    // Assert
    expect($id)->toBe(1);
    expect($primaCancellazione)->toBeTrue();
    expect($secondaCancellazione)->toBeFalse();
    expect($registro->elencaPrenotazioni())->toBe([]);
})->group('traccia');

test('La cancellazione mantiene invariati gli ID e i dati delle altre prenotazioni', function (
    int $idDaCancellare
) {
    // Arrange
    $registro = new PrenotazioneAula();
    $idInseriti = [];

    for ($i = 1; $i <= 3; $i++) {
        $dati = creaRichiesta([
            'data' => date('Y-m-d', strtotime("+$i days")),
        ]);

        $idInseriti[] = $registro->prenotaAula(...$dati);
    }

    $attese = $registro->elencaPrenotazioni();

    unset($attese[$idDaCancellare]);

    // Act
    $cancellata = $registro->cancellaPrenotazione($idDaCancellare);
    $prenotazioni = $registro->elencaPrenotazioni();

    // Assert
    expect($idInseriti)->toBe([1, 2, 3]);
    expect($cancellata)->toBeTrue();
    expect($prenotazioni)->toHaveCount(2);
    expect($prenotazioni)->not->toHaveKey($idDaCancellare);
    expect($prenotazioni)->toBe($attese);
})->with([
    'prima prenotazione' => 1,
    'prenotazione centrale' => 2,
    'ultima prenotazione' => 3,
])->group('traccia');

test('Gli ID delle prenotazioni cancellate non vengono riutilizzati', function (
    int $idDaCancellare
) {
    // Arrange
    $registro = new PrenotazioneAula();
    $idInseriti = [];

    for ($i = 1; $i <= 3; $i++) {
        $dati = creaRichiesta([
            'data' => date('Y-m-d', strtotime("+$i days")),
        ]);

        $idInseriti[] = $registro->prenotaAula(...$dati);
    }

    $cancellata = $registro->cancellaPrenotazione($idDaCancellare);

    $nuovaRichiesta = creaRichiesta([
        'data' => date('Y-m-d', strtotime('+4 days')),
    ]);

    // Act
    $nuovoId = $registro->prenotaAula(...$nuovaRichiesta);
    $prenotazioni = $registro->elencaPrenotazioni();

    // Assert
    expect($idInseriti)->toBe([1, 2, 3]);
    expect($cancellata)->toBeTrue();
    expect($nuovoId)->toBe(4);
    expect($prenotazioni)->toHaveCount(3);
    expect($prenotazioni)->toHaveKey(4);
    expect($prenotazioni)->not->toHaveKey($idDaCancellare);
})->with([
    1,
    2,
    3,
])->group('traccia');

test('Svuotare il registro non azzera il contatore', function (array $ordine) {
    // Arrange
    $registro = new PrenotazioneAula();
    $idInseriti = [];
    $cancellazioni = [];

    for ($i = 1; $i <= 3; $i++) {
        $dati = creaRichiesta([
            'data' => date('Y-m-d', strtotime("+$i days")),
        ]);

        $idInseriti[] = $registro->prenotaAula(...$dati);
    }

    // Act
    foreach ($ordine as $id) {
        $cancellazioni[] = $registro->cancellaPrenotazione($id);
    }

    $registroVuoto = $registro->elencaPrenotazioni();

    $nuovoId = $registro->prenotaAula(...creaRichiesta());

    // Assert
    expect($idInseriti)->toBe([1, 2, 3]);
    expect($cancellazioni)->toBe([true, true, true]);
    expect($registroVuoto)->toBe([]);
    expect($nuovoId)->toBe(4);
    expect($registro->elencaPrenotazioni())->toHaveKey(4);
})->with([
    'ordine crescente' => [[1, 2, 3]],
    'ordine inverso' => [[3, 2, 1]],
    'ordine non sequenziale' => [[2, 1, 3]],
])->group('traccia');

test('Una cancellazione fallita non modifica il prossimo ID', function () {
    // Arrange
    $registro = new PrenotazioneAula();

    $id1 = $registro->prenotaAula(...creaRichiesta());

    $dati = creaRichiesta([
        'data' => date('Y-m-d', strtotime('+2 days')),
    ]);

    // Act
    $cancellata = $registro->cancellaPrenotazione(999);
    $id2 = $registro->prenotaAula(...$dati);

    // Assert
    expect($id1)->toBe(1);
    expect($cancellata)->toBeFalse();
    expect($id2)->toBe(2);
    expect($registro->elencaPrenotazioni())->toHaveCount(2);
})->group('traccia');

test('Il registro accetta fino a 100 prenotazioni attive', function (int $quantita) {
    // Arrange
    $registro = new PrenotazioneAula();
    $idInseriti = [];

    // Act
    for ($i = 1; $i <= $quantita; $i++) {
        $dati = creaRichiesta([
            'data' => date('Y-m-d', strtotime("+$i days")),
        ]);

        $idInseriti[] = $registro->prenotaAula(...$dati);
    }

    $prenotazioni = $registro->elencaPrenotazioni();

    // Assert
    expect($idInseriti)->toBe(range(1, $quantita));
    expect($prenotazioni)->toHaveCount($quantita);
    expect(array_keys($prenotazioni))->toBe(range(1, $quantita));
})->with([
    99,
    100,
])->group('traccia');

test('La centunesima prenotazione viene rifiutata senza modificare il registro', function () {
    // Arrange
    $registro = new PrenotazioneAula();
    $idInseriti = [];

    for ($i = 1; $i <= 100; $i++) {
        $dati = creaRichiesta([
            'data' => date('Y-m-d', strtotime("+$i days")),
        ]);

        $idInseriti[] = $registro->prenotaAula(...$dati);
    }

    $prima = $registro->elencaPrenotazioni();

    $nuovaRichiesta = creaRichiesta([
        'data' => date('Y-m-d', strtotime('+101 days')),
    ]);

    // Act
    $id = $registro->prenotaAula(...$nuovaRichiesta);
    $dopo = $registro->elencaPrenotazioni();

    // Assert
    expect($idInseriti)->toBe(range(1, 100));
    expect($id)->toBe(0);
    expect($dopo)->toHaveCount(100);
    expect($dopo)->toBe($prima);
})->group('traccia');

test('Un registro pieno accetta nuove prenotazioni dopo una cancellazione', function (
    int $idDaCancellare
) {
    // Arrange
    $registro = new PrenotazioneAula();
    $idInseriti = [];
    $rifiuti = [];

    for ($i = 1; $i <= 100; $i++) {
        $dati = creaRichiesta([
            'data' => date('Y-m-d', strtotime("+$i days")),
        ]);

        $idInseriti[] = $registro->prenotaAula(...$dati);
    }

    $nuovaRichiesta = creaRichiesta([
        'data' => date('Y-m-d', strtotime('+101 days')),
    ]);

    $richiestaSuccessiva = creaRichiesta([
        'data' => date('Y-m-d', strtotime('+102 days')),
    ]);

    // Act
    for ($i = 0; $i < 5; $i++) {
        $rifiuti[] = $registro->prenotaAula(...$nuovaRichiesta);
    }

    $cancellata = $registro->cancellaPrenotazione($idDaCancellare);

    $dopoCancellazione = $registro->elencaPrenotazioni();

    $nuovoId = $registro->prenotaAula(...$nuovaRichiesta);

    $altroTentativo = $registro->prenotaAula(...$richiestaSuccessiva);

    $prenotazioni = $registro->elencaPrenotazioni();

    // Assert
    expect($idInseriti)->toBe(range(1, 100));
    expect($rifiuti)->toBe([0, 0, 0, 0, 0]);
    expect($cancellata)->toBeTrue();
    expect($dopoCancellazione)->toHaveCount(99);
    expect($nuovoId)->toBe(101);
    expect($altroTentativo)->toBe(0);
    expect($prenotazioni)->toHaveCount(100);
    expect($prenotazioni)->toHaveKey(101);
    expect($prenotazioni)->not->toHaveKey($idDaCancellare);
})->with([
    'prima prenotazione' => 1,
    'prenotazione centrale' => 50,
    'ultima prenotazione' => 100,
])->group('traccia');

test('È possibile cancellare una prenotazione con ID superiore a 100', function () {
    // Arrange
    $registro = new PrenotazioneAula();
    $idInseriti = [];

    for ($i = 1; $i <= 100; $i++) {
        $dati = creaRichiesta([
            'data' => date('Y-m-d', strtotime("+$i days")),
        ]);

        $idInseriti[] = $registro->prenotaAula(...$dati);
    }

    $primaCancellazione = $registro->cancellaPrenotazione(50);

    $dati101 = creaRichiesta([
        'data' => date('Y-m-d', strtotime('+101 days')),
    ]);

    $dati102 = creaRichiesta([
        'data' => date('Y-m-d', strtotime('+102 days')),
    ]);

    $id101 = $registro->prenotaAula(...$dati101);

    // Act
    $cancellata = $registro->cancellaPrenotazione(101);
    $id102 = $registro->prenotaAula(...$dati102);
    $prenotazioni = $registro->elencaPrenotazioni();

    // Assert
    expect($idInseriti)->toBe(range(1, 100));
    expect($primaCancellazione)->toBeTrue();
    expect($id101)->toBe(101);
    expect($cancellata)->toBeTrue();
    expect($id102)->toBe(102);
    expect($prenotazioni)->toHaveCount(100);
    expect($prenotazioni)->not->toHaveKey(101);
    expect($prenotazioni)->toHaveKey(102);
})->group('traccia');

test('Duecento cicli di prenotazione e cancellazione mantengono gli ID progressivi', function () {
    // Arrange
    $registro = new PrenotazioneAula();
    $idInseriti = [];
    $cancellazioni = [];
    $quantitaAttive = [];
    $dati = creaRichiesta();

    // Act
    for ($i = 1; $i <= 200; $i++) {
        $id = $registro->prenotaAula(...$dati);

        $idInseriti[] = $id;
        $quantitaAttive[] = count($registro->elencaPrenotazioni());
        $cancellazioni[] = $registro->cancellaPrenotazione($id);
    }

    // Assert
    expect($idInseriti)->toBe(range(1, 200));
    expect($quantitaAttive)->toBe(array_fill(0, 200, 1));
    expect($cancellazioni)->toBe(array_fill(0, 200, true));
    expect($registro->elencaPrenotazioni())->toBe([]);
})->group('traccia');

test('Accetta prenotazioni con docenti esistenti', function (int $idDocente) {
    // Arrange
    $registro = new PrenotazioneAula();

    $dati = creaRichiesta([
        'idDocente' => $idDocente,
    ]);

    // Act
    $id = $registro->prenotaAula(...$dati);
    $prenotazioni = $registro->elencaPrenotazioni();

    // Assert
    expect($id)->toBe(1);
    expect($prenotazioni)->toHaveCount(1);
    expect($prenotazioni[1]['idDocente'])->toBe($idDocente);
})->with([
    1,
    2,
    3,
])->group('assunzioni');

test('Rifiuta prenotazioni con docenti inesistenti', function (int $idDocente) {
    // Arrange
    $registro = new PrenotazioneAula();

    $dati = creaRichiesta([
        'idDocente' => $idDocente,
    ]);

    // Act
    $id = $registro->prenotaAula(...$dati);

    // Assert
    expect($id)->toBe(0);
    expect($registro->elencaPrenotazioni())->toBe([]);
})->with([
    0,
    -1,
    4,
    999,
    PHP_INT_MIN,
    PHP_INT_MAX,
])->group('assunzioni');

test('Accetta prenotazioni con aule esistenti', function (int $idAula) {
    // Arrange
    $registro = new PrenotazioneAula();

    $dati = creaRichiesta([
        'idAula' => $idAula,
    ]);

    // Act
    $id = $registro->prenotaAula(...$dati);
    $prenotazioni = $registro->elencaPrenotazioni();

    // Assert
    expect($id)->toBe(1);
    expect($prenotazioni)->toHaveCount(1);
    expect($prenotazioni[1]['idAula'])->toBe($idAula);
})->with([
    1,
    2,
    3,
    4,
])->group('assunzioni');

test('Rifiuta prenotazioni con aule inesistenti', function (int $idAula) {
    // Arrange
    $registro = new PrenotazioneAula();

    $dati = creaRichiesta([
        'idAula' => $idAula,
    ]);

    // Act
    $id = $registro->prenotaAula(...$dati);

    // Assert
    expect($id)->toBe(0);
    expect($registro->elencaPrenotazioni())->toBe([]);
})->with([
    0,
    -1,
    5,
    999,
    PHP_INT_MIN,
    PHP_INT_MAX,
])->group('assunzioni');

test('Rifiuta un numero di studenti non valido', function (int $numeroStudenti) {
    // Arrange
    $registro = new PrenotazioneAula();

    $dati = creaRichiesta([
        'numeroStudenti' => $numeroStudenti,
    ]);

    // Act
    $id = $registro->prenotaAula(...$dati);

    // Assert
    expect($id)->toBe(0);
    expect($registro->elencaPrenotazioni())->toBe([]);
})->with([
    -1,
    -100,
    0,
    999,
    PHP_INT_MIN,
    PHP_INT_MAX,
])->group('assunzioni');

test('Accetta una prenotazione con un solo studente', function () {
    // Arrange
    $registro = new PrenotazioneAula();

    $dati = creaRichiesta([
        'numeroStudenti' => 1,
    ]);

    // Act
    $id = $registro->prenotaAula(...$dati);
    $prenotazioni = $registro->elencaPrenotazioni();

    // Assert
    expect($id)->toBe(1);
    expect($prenotazioni)->toHaveCount(1);
    expect($prenotazioni[1]['numeroStudenti'])->toBe(1);
})->group('assunzioni');

test('Accetta un numero di studenti entro la capienza dell’aula', function (
    int $idAula,
    int $numeroStudenti
) {
    // Arrange
    $registro = new PrenotazioneAula();

    $dati = creaRichiesta([
        'idAula' => $idAula,
        'numeroStudenti' => $numeroStudenti,
    ]);

    // Act
    $id = $registro->prenotaAula(...$dati);
    $prenotazioni = $registro->elencaPrenotazioni();

    // Assert
    expect($id)->toBe(1);
    expect($prenotazioni)->toHaveCount(1);
    expect($prenotazioni[1]['numeroStudenti'])->toBe($numeroStudenti);
    expect($prenotazioni[1]['idAula'])->toBe($idAula);
})->with([
    'Aula A con 19 studenti' => [1, 19],
    'Aula A con 20 studenti' => [1, 20],
    'Aula B con 29 studenti' => [2, 29],
    'Aula B con 30 studenti' => [2, 30],
    'Laboratorio con 14 studenti' => [3, 14],
    'Laboratorio con 15 studenti' => [3, 15],
    'Aula magna con 99 studenti' => [4, 99],
    'Aula magna con 100 studenti' => [4, 100],
])->group('assunzioni');

test('Rifiuta un numero di studenti superiore alla capienza dell’aula', function (
    int $idAula,
    int $numeroStudenti
) {
    // Arrange
    $registro = new PrenotazioneAula();

    $dati = creaRichiesta([
        'idAula' => $idAula,
        'numeroStudenti' => $numeroStudenti,
    ]);

    // Act
    $id = $registro->prenotaAula(...$dati);

    // Assert
    expect($id)->toBe(0);
    expect($registro->elencaPrenotazioni())->toBe([]);
})->with([
    'Aula A con 21 studenti' => [1, 21],
    'Aula B con 31 studenti' => [2, 31],
    'Laboratorio con 16 studenti' => [3, 16],
    'Aula magna con 101 studenti' => [4, 101],
])->group('assunzioni');

test('Accetta prenotazioni durante weekend e festività', function (string $data) {
    // Arrange
    $registro = new PrenotazioneAula();

    $dati = creaRichiesta([
        'data' => $data,
    ]);

    // Act
    $id = $registro->prenotaAula(...$dati);
    $prenotazioni = $registro->elencaPrenotazioni();

    // Assert
    expect($id)->toBe(1);
    expect($prenotazioni)->toHaveCount(1);
    expect($prenotazioni[1]['data'])->toBe($data);
})->with([
    'sabato' => date('Y-m-d', strtotime('next Saturday')),
    'domenica' => date('Y-m-d', strtotime('next Sunday')),
    'Natale' => (date('Y') + 1) . '-12-25',
    'Capodanno' => (date('Y') + 1) . '-01-01',
])->group('assunzioni');

test('Rifiuta prenotazioni con date passate', function (string $data) {
    // Arrange
    $registro = new PrenotazioneAula();

    $dati = creaRichiesta([
        'data' => $data,
    ]);

    // Act
    $id = $registro->prenotaAula(...$dati);

    // Assert
    expect($id)->toBe(0);
    expect($registro->elencaPrenotazioni())->toBe([]);
})->with([
    'ieri' => date('Y-m-d', strtotime('yesterday')),
    'una settimana fa' => date('Y-m-d', strtotime('-7 days')),
    'un anno fa' => date('Y-m-d', strtotime('-1 year')),
    'data molto lontana nel passato' => '2000-01-01',
])->group('assunzioni');

test('Le prenotazioni per oggi rispettano l’orario corrente', function (
    string $inizio,
    string $fine
) {
    // Arrange
    $registro = new PrenotazioneAula();
    $adesso = new DateTimeImmutable();

    $dati = creaRichiesta([
        'data' => $adesso->format('Y-m-d'),
        'oraInizio' => $inizio,
        'oraFine' => $fine,
    ]);

    if ($adesso->format('H:i') === $inizio) {
        $this->markTestSkipped('Il test coincide con il minuto di inizio.');
    }

    $idAtteso = $adesso->format('H:i') < $inizio ? 1 : 0;

    // Act
    $id = $registro->prenotaAula(...$dati);
    $prenotazioni = $registro->elencaPrenotazioni();

    // Assert
    expect($id)->toBe($idAtteso);
    expect($prenotazioni)->toHaveCount($idAtteso);
})->with([
    ['08:00', '09:00'],
    ['12:00', '13:00'],
    ['15:00', '16:00'],
    ['19:00', '20:00'],
])->group('assunzioni');

test('Accetta il 29 febbraio di un anno bisestile', function () {
    // Arrange
    $registro = new PrenotazioneAula();

    $anno = (int) date('Y') + 1;

    while (!checkdate(2, 29, $anno)) {
        $anno++;
    }

    $dati = creaRichiesta([
        'data' => "$anno-02-29",
    ]);

    // Act
    $id = $registro->prenotaAula(...$dati);

    // Assert
    expect($id)->toBe(1);
    expect($registro->elencaPrenotazioni())->toHaveCount(1);
})->group('assunzioni');

test('Rifiuta il 29 febbraio di un anno non bisestile', function () {
    // Arrange
    $registro = new PrenotazioneAula();

    $anno = (int) date('Y') + 1;

    while (checkdate(2, 29, $anno)) {
        $anno++;
    }

    $dati = creaRichiesta([
        'data' => "$anno-02-29",
    ]);

    // Act
    $id = $registro->prenotaAula(...$dati);

    // Assert
    expect($id)->toBe(0);
    expect($registro->elencaPrenotazioni())->toBe([]);
})->group('assunzioni');

test('Accetta date realmente esistenti ai limiti del calendario', function (string $modello) {
    // Arrange
    $registro = new PrenotazioneAula();

    $anno = (string) ((int) date('Y') + 1);
    $data = str_replace('AAAA', $anno, $modello);

    $dati = creaRichiesta([
        'data' => $data,
    ]);

    // Act
    $id = $registro->prenotaAula(...$dati);
    $prenotazioni = $registro->elencaPrenotazioni();

    // Assert
    expect($id)->toBe(1);
    expect($prenotazioni)->toHaveCount(1);
    expect($prenotazioni[1]['data'])->toBe($data);
})->with([
    'primo giorno dell’anno' => 'AAAA-01-01',
    'ultimo giorno dell’anno' => 'AAAA-12-31',
    '28 febbraio' => 'AAAA-02-28',
    '30 aprile' => 'AAAA-04-30',
    '31 gennaio' => 'AAAA-01-31',
])->group('assunzioni');

test('Rifiuta date impossibili o con formato errato', function (string $modello) {
    // Arrange
    $registro = new PrenotazioneAula();

    $anno = (string) ((int) date('Y') + 1);
    $data = str_replace('AAAA', $anno, $modello);

    $dati = creaRichiesta([
        'data' => $data,
    ]);

    // Act
    $id = $registro->prenotaAula(...$dati);

    // Assert
    expect($id)->toBe(0);
    expect($registro->elencaPrenotazioni())->toBe([]);
})->with([
    '30 febbraio' => 'AAAA-02-30',
    '31 febbraio' => 'AAAA-02-31',
    '31 aprile' => 'AAAA-04-31',
    '31 giugno' => 'AAAA-06-31',
    '31 settembre' => 'AAAA-09-31',
    '31 novembre' => 'AAAA-11-31',
    'mese zero' => 'AAAA-00-15',
    'mese tredici' => 'AAAA-13-15',
    'giorno zero' => 'AAAA-01-00',
    'giorno trentadue' => 'AAAA-01-32',
    'data nulla' => '0000-00-00',
    'valori impossibili' => '9999-99-99',
    'mese senza zero iniziale' => 'AAAA-1-18',
    'giorno senza zero iniziale' => 'AAAA-01-8',
    'anno di due cifre' => '27-01-18',
    'formato invertito' => '18-01-AAAA',
    'separatore con barra' => 'AAAA/01/18',
    'separatore con punto' => 'AAAA.01.18',
    'separatori assenti' => 'AAAA0118',
    'data incompleta' => 'AAAA-01',
    'data con orario aggiuntivo' => 'AAAA-01-18 10:00',
    'spazio iniziale' => ' AAAA-01-18',
    'spazio finale' => 'AAAA-01-18 ',
    'stringa vuota' => '',
    'solo spazi' => '   ',
    'testo alfabetico' => 'abc',
    'caratteri misti' => '202A-01-18',
    'espressione temporale relativa' => 'tomorrow',
    'caratteri aggiuntivi' => 'AAAA-01-18abc',
    'ritorno a capo finale' => "AAAA-01-18\n",
    'carattere nullo' => "AAAA-01-18\0",
])->group('assunzioni');

test('Rifiuta orari con formato errato', function (
    string $campo,
    string $valore
) {
    // Arrange
    $registro = new PrenotazioneAula();

    $dati = creaRichiesta([
        'oraInizio' => '08:00',
        'oraFine' => '20:00',
    ]);

    $dati[$campo] = $valore;

    // Act
    $id = $registro->prenotaAula(...$dati);

    // Assert
    expect($id)->toBe(0);
    expect($registro->elencaPrenotazioni())->toBe([]);
})->with([
    'oraInizio',
    'oraFine',
])->with([
    'ora 24' => '24:00',
    'oltre le 24' => '24:01',
    'ora inesistente' => '25:00',
    'sessanta minuti' => '10:60',
    'minuti inesistenti' => '10:99',
    'orario impossibile' => '99:99',
    'ora negativa' => '-1:00',
    'minuti negativi' => '10:-1',
    'ora senza zero iniziale' => '9:00',
    'minuti senza zero iniziale' => '10:5',
    'formato abbreviato' => '9:5',
    'solo ore' => '10',
    'minuti assenti' => '10:',
    'ora assente' => ':30',
    'separatore con punto' => '10.30',
    'separatore con trattino' => '10-30',
    'separatore assente' => '1030',
    'secondi aggiuntivi' => '10:30:00',
    'formato a dodici ore' => '10:30 AM',
    'spazio iniziale' => ' 10:30',
    'spazio finale' => '10:30 ',
    'stringa vuota' => '',
    'solo spazi' => '   ',
    'testo alfabetico' => 'abc',
    'caratteri misti' => '1A:30',
    'caratteri aggiuntivi' => '10:30abc',
    'ritorno a capo finale' => "10:30\n",
    'carattere nullo' => "10:30\0",
])->group('assunzioni');

test('Accetta intervalli validi durante l’orario di apertura', function (
    string $inizio,
    string $fine
) {
    // Arrange
    $registro = new PrenotazioneAula();

    $dati = creaRichiesta([
        'oraInizio' => $inizio,
        'oraFine' => $fine,
    ]);

    // Act
    $id = $registro->prenotaAula(...$dati);
    $prenotazioni = $registro->elencaPrenotazioni();

    // Assert
    expect($id)->toBe(1);
    expect($prenotazioni)->toHaveCount(1);
    expect($prenotazioni[1]['oraInizio'])->toBe($inizio);
    expect($prenotazioni[1]['oraFine'])->toBe($fine);
})->with([
    'intera giornata' => ['08:00', '20:00'],
    'prima ora disponibile' => ['08:00', '09:00'],
    'ultima ora disponibile' => ['19:00', '20:00'],
    'durata esatta di 60 minuti' => ['10:17', '11:17'],
    'durata di 61 minuti' => ['10:17', '11:18'],
    'minuti arbitrari' => ['10:17', '11:43'],
    'cambio di ora' => ['09:59', '10:59'],
    'prenotazione di più ore' => ['09:15', '17:45'],
    'quasi tutta la giornata' => ['08:01', '19:59'],
])->group('assunzioni');

test('Rifiuta intervalli temporali non validi', function (
    string $inizio,
    string $fine
) {
    // Arrange
    $registro = new PrenotazioneAula();

    $dati = creaRichiesta([
        'oraInizio' => $inizio,
        'oraFine' => $fine,
    ]);

    // Act
    $id = $registro->prenotaAula(...$dati);

    // Assert
    expect($id)->toBe(0);
    expect($registro->elencaPrenotazioni())->toBe([]);
})->with([
    'durata nulla' => ['10:00', '10:00'],
    'intervallo invertito' => ['11:00', '10:00'],
    'fine precedente di un minuto' => ['10:30', '10:29'],
    'durata di un minuto' => ['10:00', '10:01'],
    'durata di trenta minuti' => ['10:00', '10:30'],
    'durata di 59 minuti' => ['10:17', '11:16'],
    '59 minuti prima della chiusura' => ['19:01', '20:00'],
    'inizio prima dell’apertura' => ['07:59', '09:00'],
    'fine dopo la chiusura' => ['19:00', '20:01'],
    'interamente prima dell’apertura' => ['06:00', '07:00'],
    'interamente dopo la chiusura' => ['21:00', '22:00'],
    'inizio alla chiusura' => ['20:00', '21:00'],
    'fine all’apertura' => ['07:00', '08:00'],
    'attraversamento della mezzanotte' => ['19:00', '08:00'],
    'intera giornata solare' => ['00:00', '23:59'],
])->group('assunzioni');

test('Rifiuta intervalli sovrapposti a una prenotazione dalle 10 alle 12', function (
    int $idDocente,
    int $idAula,
    string $inizio,
    string $fine
) {
    // Arrange
    $registro = new PrenotazioneAula();

    $primaRichiesta = creaRichiesta([
        'oraInizio' => '10:00',
        'oraFine' => '12:00',
    ]);

    $id1 = $registro->prenotaAula(...$primaRichiesta);
    $prima = $registro->elencaPrenotazioni();

    $secondaRichiesta = creaRichiesta([
        'idDocente' => $idDocente,
        'idAula' => $idAula,
        'oraInizio' => $inizio,
        'oraFine' => $fine,
    ]);

    // Act
    $id2 = $registro->prenotaAula(...$secondaRichiesta);
    $dopo = $registro->elencaPrenotazioni();

    // Assert
    expect($id1)->toBe(1);
    expect($id2)->toBe(0);
    expect($dopo)->toHaveCount(1);
    expect($dopo)->toBe($prima);
})->with([
    'stessa aula e docente diverso' => [2, 1],
    'stesso docente e aula diversa' => [1, 2],
    'stessa aula e stesso docente' => [1, 1],
])->with([
    'intervallo identico' => ['10:00', '12:00'],
    'sovrapposizione iniziale' => ['09:00', '11:00'],
    'sovrapposizione finale' => ['11:00', '13:00'],
    'intervallo completamente interno' => ['10:30', '11:30'],
    'intervallo completamente contenente' => ['09:00', '13:00'],
    'stesso inizio e fine precedente' => ['10:00', '11:00'],
    'stesso inizio e fine successiva' => ['10:00', '13:00'],
    'stessa fine e inizio successivo' => ['11:00', '12:00'],
    'stessa fine e inizio precedente' => ['09:00', '12:00'],
    'sovrapposizione iniziale di un minuto' => ['09:00', '10:01'],
    'sovrapposizione finale di un minuto' => ['11:59', '13:00'],
])->group('assunzioni');

test('Accetta intervalli senza sovrapposizioni rispetto alla fascia dalle 10 alle 12', function (
    int $idDocente,
    int $idAula,
    string $inizio,
    string $fine
) {
    // Arrange
    $registro = new PrenotazioneAula();

    $primaRichiesta = creaRichiesta([
        'oraInizio' => '10:00',
        'oraFine' => '12:00',
    ]);

    $id1 = $registro->prenotaAula(...$primaRichiesta);

    $secondaRichiesta = creaRichiesta([
        'idDocente' => $idDocente,
        'idAula' => $idAula,
        'oraInizio' => $inizio,
        'oraFine' => $fine,
    ]);

    // Act
    $id2 = $registro->prenotaAula(...$secondaRichiesta);
    $prenotazioni = $registro->elencaPrenotazioni();

    // Assert
    expect($id1)->toBe(1);
    expect($id2)->toBe(2);
    expect($prenotazioni)->toHaveCount(2);
    expect(array_keys($prenotazioni))->toBe([1, 2]);
})->with([
    'stessa aula e docente diverso' => [2, 1],
    'stesso docente e aula diversa' => [1, 2],
    'stessa aula e stesso docente' => [1, 1],
])->with([
    'consecutiva precedente' => ['09:00', '10:00'],
    'consecutiva successiva' => ['12:00', '13:00'],
    'completamente precedente' => ['08:00', '09:00'],
    'completamente successiva' => ['13:00', '14:00'],
    'un minuto di distanza prima' => ['08:59', '09:59'],
    'un minuto di distanza dopo' => ['12:01', '13:01'],
])->group('assunzioni');

test('Verifica le combinazioni di aula docente data e orario', function (
    int $idDocente,
    int $idAula,
    int $giorni,
    bool $simultanea
) {
    // Arrange
    $registro = new PrenotazioneAula();

    $id1 = $registro->prenotaAula(...creaRichiesta());

    $dati = creaRichiesta([
        'idDocente' => $idDocente,
        'idAula' => $idAula,
        'numeroStudenti' => 5,
        'data' => date('Y-m-d', strtotime("+$giorni days")),
        'oraInizio' => $simultanea ? '10:00' : '14:00',
        'oraFine' => $simultanea ? '11:00' : '15:00',
    ]);

    $conflitto = $giorni === 1
        && $simultanea
        && ($idDocente === 1 || $idAula === 1);

    $idAtteso = $conflitto ? 0 : 2;
    $quantitaAttesa = $conflitto ? 1 : 2;

    // Act
    $id2 = $registro->prenotaAula(...$dati);
    $prenotazioni = $registro->elencaPrenotazioni();

    // Assert
    expect($id1)->toBe(1);
    expect($id2)->toBe($idAtteso);
    expect($prenotazioni)->toHaveCount($quantitaAttesa);
})->with([
    'stesso docente' => 1,
    'docente diverso' => 2,
])->with([
    'stessa aula' => 1,
    'aula diversa' => 2,
])->with([
    'stessa data' => 1,
    'data diversa' => 2,
])->with([
    'stesso orario' => true,
    'orario diverso' => false,
])->group('assunzioni');

test('Non permette di condividere la stessa aula anche quando rimangono posti disponibili', function () {
    // Arrange
    $registro = new PrenotazioneAula();

    $primaRichiesta = creaRichiesta([
        'idDocente' => 1,
        'idAula' => 4,
        'numeroStudenti' => 10,
    ]);

    $secondaRichiesta = creaRichiesta([
        'idDocente' => 2,
        'idAula' => 4,
        'numeroStudenti' => 10,
    ]);

    $id1 = $registro->prenotaAula(...$primaRichiesta);

    // Act
    $id2 = $registro->prenotaAula(...$secondaRichiesta);

    // Assert
    expect($id1)->toBe(1);
    expect($id2)->toBe(0);
    expect($registro->elencaPrenotazioni())->toHaveCount(1);
})->group('assunzioni');

test('Verifica i conflitti con più prenotazioni inserite fuori ordine cronologico', function (
    string $inizio,
    string $fine,
    int $idAtteso
) {
    // Arrange
    $registro = new PrenotazioneAula();

    $id1 = $registro->prenotaAula(...creaRichiesta([
        'oraInizio' => '12:00',
        'oraFine' => '13:00',
    ]));

    $id2 = $registro->prenotaAula(...creaRichiesta([
        'oraInizio' => '08:00',
        'oraFine' => '09:00',
    ]));

    $id3 = $registro->prenotaAula(...creaRichiesta([
        'oraInizio' => '10:00',
        'oraFine' => '11:00',
    ]));

    $prima = $registro->elencaPrenotazioni();

    $dati = creaRichiesta([
        'oraInizio' => $inizio,
        'oraFine' => $fine,
        'idDocente' => 2,
    ]);

    // Act
    $id4 = $registro->prenotaAula(...$dati);
    $dopo = $registro->elencaPrenotazioni();

    // Assert
    expect([$id1, $id2, $id3])->toBe([1, 2, 3]);
    expect($id4)->toBe($idAtteso);

    if ($idAtteso === 0) {
        expect($dopo)->toBe($prima);
    } else {
        expect($dopo)->toHaveCount(4);
        expect($dopo)->toHaveKey(4);
    }
})->with([
    'conflitto con la prima' => ['12:00', '13:00', 0],
    'conflitto con la seconda' => ['08:00', '09:00', 0],
    'conflitto con la terza' => ['10:00', '11:00', 0],
    'primo intervallo libero' => ['09:00', '10:00', 4],
    'secondo intervallo libero' => ['11:00', '12:00', 4],
    'conflitto con due prenotazioni iniziali' => ['08:30', '10:30', 0],
    'conflitto con due prenotazioni finali' => ['10:30', '12:30', 0],
    'conflitto con tutte le prenotazioni' => ['08:00', '20:00', 0],
    'conflitto di un minuto' => ['09:00', '10:01', 0],
])->group('assunzioni');

test('Una richiesta rifiutata non consuma il primo ID disponibile', function (array $modifiche) {
    // Arrange
    $registro = new PrenotazioneAula();

    $richiestaErrata = creaRichiesta($modifiche);
    $richiestaValida = creaRichiesta();

    // Act
    $idRifiutato = $registro->prenotaAula(...$richiestaErrata);
    $dopoRifiuto = $registro->elencaPrenotazioni();

    $idValido = $registro->prenotaAula(...$richiestaValida);
    $prenotazioni = $registro->elencaPrenotazioni();

    // Assert
    expect($idRifiutato)->toBe(0);
    expect($dopoRifiuto)->toBe([]);
    expect($idValido)->toBe(1);
    expect($prenotazioni)->toHaveCount(1);
    expect($prenotazioni)->toHaveKey(1);
})->with([
    'docente inesistente' => [['idDocente' => 999]],
    'aula inesistente' => [['idAula' => 999]],
    'capienza superata' => [['numeroStudenti' => 21]],
    'studenti negativi' => [['numeroStudenti' => -1]],
    'zero studenti' => [['numeroStudenti' => 0]],
    'data errata' => [['data' => 'data-errata']],
    'data passata' => [['data' => date('Y-m-d', strtotime('yesterday'))]],
    'ora iniziale errata' => [['oraInizio' => '25:00']],
    'ora finale errata' => [['oraFine' => '10:99']],
    'durata insufficiente' => [['oraFine' => '10:30']],
    'più errori contemporaneamente' => [[
        'idDocente' => -1,
        'idAula' => 0,
        'numeroStudenti' => -10,
        'data' => '',
    ]],
])->group('assunzioni');

test('Una prenotazione rifiutata non modifica le prenotazioni esistenti', function (
    array $modifiche
) {
    // Arrange
    $registro = new PrenotazioneAula();

    $id1 = $registro->prenotaAula(...creaRichiesta());

    $prima = $registro->elencaPrenotazioni();

    $richiestaErrata = creaRichiesta(array_replace([
        'data' => date('Y-m-d', strtotime('+2 days')),
    ], $modifiche));

    $richiestaValida = creaRichiesta([
        'data' => date('Y-m-d', strtotime('+3 days')),
    ]);

    // Act
    $idRifiutato = $registro->prenotaAula(...$richiestaErrata);
    $dopoRifiuto = $registro->elencaPrenotazioni();

    $id2 = $registro->prenotaAula(...$richiestaValida);

    // Assert
    expect($id1)->toBe(1);
    expect($idRifiutato)->toBe(0);
    expect($dopoRifiuto)->toBe($prima);
    expect($id2)->toBe(2);
    expect($registro->elencaPrenotazioni())->toHaveCount(2);
})->with([
    'docente inesistente' => [['idDocente' => 999]],
    'aula inesistente' => [['idAula' => 999]],
    'capienza superata' => [['numeroStudenti' => 21]],
    'numero studenti negativo' => [['numeroStudenti' => -1]],
    'data inesistente' => [['data' => '9999-02-30']],
    'orario inesistente' => [['oraInizio' => '99:99']],
    'durata insufficiente' => [['oraFine' => '10:30']],
])->group('assunzioni');

test('Numerosi rifiuti consecutivi non modificano il contatore', function () {
    // Arrange
    $registro = new PrenotazioneAula();

    $richiestaErrata = creaRichiesta([
        'idAula' => 999,
    ]);

    $richiestaValida = creaRichiesta();

    $rifiuti = [];

    // Act
    for ($i = 0; $i < 100; $i++) {
        $rifiuti[] = $registro->prenotaAula(...$richiestaErrata);
    }

    $dopoRifiuti = $registro->elencaPrenotazioni();

    $id = $registro->prenotaAula(...$richiestaValida);

    // Assert
    expect($rifiuti)->toBe(array_fill(0, 100, 0));
    expect($dopoRifiuti)->toBe([]);
    expect($id)->toBe(1);
    expect($registro->elencaPrenotazioni())->toHaveCount(1);
})->group('assunzioni');

test('Una prenotazione cancellata può essere effettuata nuovamente con un nuovo ID', function () {
    // Arrange
    $registro = new PrenotazioneAula();

    $dati = creaRichiesta();

    $id1 = $registro->prenotaAula(...$dati);

    // Act
    $duplicato = $registro->prenotaAula(...$dati);
    $cancellata = $registro->cancellaPrenotazione($id1);

    $id2 = $registro->prenotaAula(...$dati);

    $vecchiaCancellazione = $registro->cancellaPrenotazione($id1);

    $prenotazioni = $registro->elencaPrenotazioni();

    // Assert
    expect($id1)->toBe(1);
    expect($duplicato)->toBe(0);
    expect($cancellata)->toBeTrue();
    expect($id2)->toBe(2);
    expect($vecchiaCancellazione)->toBeFalse();
    expect($prenotazioni)->toHaveCount(1);
    expect($prenotazioni)->not->toHaveKey(1);
    expect($prenotazioni)->toHaveKey(2);
})->group('assunzioni');

test('La cancellazione rende nuovamente disponibili aula e docente', function (
    int $idDocente,
    int $idAula
) {
    // Arrange
    $registro = new PrenotazioneAula();

    $id1 = $registro->prenotaAula(...creaRichiesta());

    $nuovaRichiesta = creaRichiesta([
        'idDocente' => $idDocente,
        'idAula' => $idAula,
    ]);

    // Act
    $primaDellaCancellazione = $registro->prenotaAula(...$nuovaRichiesta);

    $cancellata = $registro->cancellaPrenotazione($id1);

    $dopoLaCancellazione = $registro->prenotaAula(...$nuovaRichiesta);

    $prenotazioni = $registro->elencaPrenotazioni();

    // Assert
    expect($id1)->toBe(1);
    expect($primaDellaCancellazione)->toBe(0);
    expect($cancellata)->toBeTrue();
    expect($dopoLaCancellazione)->toBe(2);
    expect($prenotazioni)->toHaveCount(1);
    expect($prenotazioni)->toHaveKey(2);
    expect($prenotazioni[2]['idDocente'])->toBe($idDocente);
    expect($prenotazioni[2]['idAula'])->toBe($idAula);
})->with([
    'stessa aula e docente diverso' => [2, 1],
    'stesso docente e aula diversa' => [1, 2],
    'stessa aula e stesso docente' => [1, 1],
])->group('assunzioni');

test('Liberare la fascia centrale lascia protette le due prenotazioni adiacenti', function () {
    // Arrange
    $registro = new PrenotazioneAula();

    $id1 = $registro->prenotaAula(...creaRichiesta([
        'oraInizio' => '09:00',
        'oraFine' => '10:00',
    ]));

    $id2 = $registro->prenotaAula(...creaRichiesta([
        'oraInizio' => '10:00',
        'oraFine' => '11:00',
    ]));

    $id3 = $registro->prenotaAula(...creaRichiesta([
        'oraInizio' => '11:00',
        'oraFine' => '12:00',
    ]));

    // Act
    $cancellata = $registro->cancellaPrenotazione($id2);

    $conflittoPrecedente = $registro->prenotaAula(...creaRichiesta([
        'oraInizio' => '09:59',
        'oraFine' => '11:00',
    ]));

    $conflittoSuccessivo = $registro->prenotaAula(...creaRichiesta([
        'oraInizio' => '10:00',
        'oraFine' => '11:01',
    ]));

    $nuovoId = $registro->prenotaAula(...creaRichiesta([
        'oraInizio' => '10:00',
        'oraFine' => '11:00',
    ]));

    $vecchiaCancellazione = $registro->cancellaPrenotazione($id2);

    $prenotazioni = $registro->elencaPrenotazioni();

    // Assert
    expect([$id1, $id2, $id3])->toBe([1, 2, 3]);
    expect($cancellata)->toBeTrue();
    expect($conflittoPrecedente)->toBe(0);
    expect($conflittoSuccessivo)->toBe(0);
    expect($nuovoId)->toBe(4);
    expect($vecchiaCancellazione)->toBeFalse();
    expect($prenotazioni)->toHaveCount(3);
    expect(array_keys($prenotazioni))->toBe([1, 3, 4]);
})->group('assunzioni');