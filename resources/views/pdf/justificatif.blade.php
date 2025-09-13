<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Justificatif de Rendez-vous</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            line-height: 1.4;
            color: #333;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #007bff;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        .header h1 {
            color: #007bff;
            margin-bottom: 10px;
        }
        .info-section {
            margin-bottom: 25px;
        }
        .info-section h3 {
            background-color: #f8f9fa;
            padding: 8px;
            margin-bottom: 15px;
            color: #495057;
            border-left: 4px solid #007bff;
        }
        .row {
            display: table;
            width: 100%;
            margin-bottom: 8px;
        }
        .col {
            display: table-cell;
            width: 50%;
            padding: 5px;
        }
        .qr-section {
            text-align: center;
            margin-top: 30px;
            border-top: 1px solid #dee2e6;
            padding-top: 20px;
        }
        .footer {
            position: fixed;
            bottom: 30px;
            left: 0;
            right: 0;
            text-align: center;
            font-size: 10px;
            color: #6c757d;
        }
        .reference {
            background-color: #e9ecef;
            padding: 10px;
            border-radius: 4px;
            text-align: center;
            font-weight: bold;
            color: #495057;
        }
    </style>
</head>
<body>
<div class="header">
    <h1>JUSTIFICATIF DE RENDEZ-VOUS MÉDICAL</h1>
    <p>Numéro: {{ $numeroJustificatif }}</p>
    <p>Généré le: {{ $dateGeneration }}</p>
</div>

<div class="reference">
    Référence du rendez-vous: {{ $rendezVous->reference }}
</div>

<div class="info-section">
    <h3>Informations Patient</h3>
    <div class="row">
        <div class="col"><strong>Nom:</strong> {{ $rendezVous->patient->user->nom }}</div>
        <div class="col"><strong>Prénom:</strong> {{ $rendezVous->patient->user->prenom }}</div>
    </div>
    <div class="row">
        <div class="col"><strong>Email:</strong> {{ $rendezVous->patient->user->email }}</div>
        <div class="col"><strong>Téléphone:</strong> {{ $rendezVous->patient->user->telephone ?? 'Non renseigné' }}</div>
    </div>
</div>

<div class="info-section">
    <h3>Informations Médecin</h3>
    <div class="row">
        <div class="col"><strong>Dr:</strong> {{ $rendezVous->medecin->user->nom_complet }}</div>
        <div class="col"><strong>Spécialité:</strong> {{ $rendezVous->medecin->specialite->nom }}</div>
    </div>
    <div class="row">
        <div class="col"><strong>Cabinet:</strong> {{ $rendezVous->medecin->cabinet_nom ?? 'Non renseigné' }}</div>
        <div class="col"><strong>Téléphone:</strong> {{ $rendezVous->medecin->user->telephone ?? 'Non renseigné' }}</div>
    </div>
    @if($rendezVous->medecin->cabinet_adresse)
        <div class="row">
            <div class="col" colspan="2"><strong>Adresse:</strong> {{ $rendezVous->medecin->cabinet_adresse }}</div>
        </div>
    @endif
</div>

<div class="info-section">
    <h3>Détails du Rendez-vous</h3>
    <div class="row">
        <div class="col"><strong>Date:</strong> {{ $rendezVous->date_heure->format('d/m/Y') }}</div>
        <div class="col"><strong>Heure:</strong> {{ $rendezVous->date_heure->format('H:i') }}</div>
    </div>
    <div class="row">
        <div class="col"><strong>Durée:</strong> {{ $rendezVous->duree }} minutes</div>
        <div class="col"><strong>Statut:</strong> {{ ucfirst($rendezVous->statut) }}</div>
    </div>
    @if($rendezVous->motif)
        <div class="row">
            <div class="col" colspan="2"><strong>Motif:</strong> {{ $rendezVous->motif }}</div>
        </div>
    @endif
</div>

@if($rendezVous->type_paiement === 'en_ligne' && $rendezVous->statut_paiement === 'paye')
    <div class="info-section">
        <h3>Informations de Paiement</h3>
        <div class="row">
            <div class="col"><strong>Montant:</strong> {{ number_format($rendezVous->montant, 2) }} €</div>
            <div class="col"><strong>Mode:</strong> Paiement en ligne</div>
        </div>
        <div class="row">
            <div class="col"><strong>Statut:</strong> Payé</div>
            <div class="col"><strong>Date:</strong> {{ $rendezVous->paiement?->paye_at?->format('d/m/Y H:i') ?? 'N/A' }}</div>
        </div>
    </div>
@endif

<div class="qr-section">
    <p><strong>Code QR de vérification:</strong></p>
    {!! $qrCode !!}
    <p style="font-size: 10px; margin-top: 10px;">
        Scannez ce code pour vérifier l'authenticité de ce justificatif
    </p>
</div>

<div class="footer">
    <p>Ce document a été généré automatiquement par la Plateforme de Rendez-vous Médicaux</p>
    <p>Pour toute question, contactez le service client</p>
</div>
</body>
</html>
