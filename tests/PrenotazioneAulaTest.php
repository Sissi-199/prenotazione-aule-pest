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

// Red Team. Aggiungete qui un test per ciascun comportamento concordato.
// 1. Arrange. Create un registro nuovo e preparate la situazione iniziale.
// 2. Act. Eseguite l'operazione da verificare.
// 3. Assert. Confrontate il risultato con quello atteso usando expect(...).
