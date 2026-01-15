<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, Helvetica, sans-serif; }
        .wrapper { margin: 0 -20px; padding: 0 15px; }
        .header { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #000; padding-bottom: 10px; margin-bottom: 15px; }
        .company-logo { width: 100px; height: auto; }
        .company-info { text-align: left; font-size: 14px; }
        .date { text-align: right; font-size: 14px; }
        .title { text-align: center; font-size: 16px; font-weight: bold; margin-top: 10px; text-transform: uppercase; }
        .year { background-color: #e0f7fa; font-size: 18px; font-weight: bold; }
        .folder { background-color: #fce4ec; font-size: 16px; font-weight: bold; padding-left: 20px; }
        .table { width: 100%; border-collapse: collapse; font-size: 13px; margin-top: 10px; }
        .table th, .table td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        .table th { background-color: #ccc; color: #000; }
        .footer { position: fixed; bottom: 20px; width: 100%; display: flex; justify-content: space-between; font-size: 12px; border-top: 1px solid #000; padding-top: 5px; }
    </style>
</head>
<body>
<div class="wrapper">
    <div class="header">
        <div class="date">
            <strong>Généré le:</strong> <?php echo date('d/m/Y H:i'); ?>
        </div>
        <div class="company-info">
            <img src="{{ public_path('/storage/images/' . $settings->logo) }}" class="company-logo" alt="Logo de l'entreprise">
            <div>
                <strong>{{ $settings->company_name }}</strong> <br>
                {{ $settings->address }} <br>
                Téléphone: {{ $settings->phone_number }} <br>
                Email: {{ $settings->email }}
            </div>
        </div>
    </div>

    <div class="title">
        {{ $title }}
    </div>

    @if(isset($reportData[0]['year']) && isset($reportData[0]['folders']))
        <table class="table">
            <thead>
            <tr>
                <th>#</th>
                <th>Numéro du Dossier</th>
                <th>Sujet</th>
                <th>Numéro de Boîte</th>
                <th>Emplacement</th>
                <th>Actif</th>
                <th>Perdu</th>
                <th>Nombre de Versions</th>
                <th>Date de Création</th>
            </tr>
            </thead>
            <tbody>
            @php $counter = 1; @endphp
            @foreach($reportData as $yearGroup)
                <tr class="year">
                    <td colspan="9">Année: <span style="color: #007BFF; font-size: 20px;">{{ $yearGroup['year'] }}</span></td>
                </tr>
                @foreach($yearGroup['folders'] as $folder)
                    <tr class="folder" style="background-color: {{ $folder['color'] }}; font-size: 16px; font-weight: bold; padding-left: 20px;">
                        <td colspan="9">Dossier: {{ $folder['name'] }}</td>
                    </tr>
                    @foreach($folder['documents'] as $document)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $document['case_number'] ?? '' }}</td>
                            <td>{{ $document['subject'] }}</td>
                            <td>{{ $document['box_number'] }}</td>
                            <td>{{ $document['location'] }}</td>
                            <td>{{ $document['active'] }}</td>
                            <td>{{ $document['lost'] }}</td>
                            <td>{{ $document['versions'] }}</td>
                            <td>{{ $document['created_at'] }}</td>
                        </tr>
                    @endforeach
                @endforeach
            @endforeach
            </tbody>
        </table>
    @elseif(isset($reportData[0]['folder']))
        <table class="table">
            <thead>
            <tr>
                <th>#</th>
                <th>Numéro du Dossier</th>
                <th>Numéro de Boîte</th>
                <th>Emplacement</th>
                <th>Sujet</th>
                <th>Actif</th>
                <th>Perdu</th>
                <th>Nombre de Versions</th>
                <th>Date de Création</th>
            </tr>
            </thead>
            <tbody>
            @php $counter = 1; @endphp
            @foreach($reportData as $folderGroup)
                <tr class="folder" style="background-color: {{ $folderGroup['color'] ?? '#fce4ec' }}; padding-left: 20px;">
                    <td colspan="9">Dossier: {{ $folderGroup['folder'] }}</td>
                </tr>
                @foreach($folderGroup['documents'] as $document)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $document['case_number'] ?? '' }}</td>
                        <td>{{ $document['box_number'] }}</td>
                        <td>{{ $document['location'] }}</td>
                        <td>{{ $document['subject'] }}</td>
                        <td>{{ $document['active'] }}</td>
                        <td>{{ $document['lost'] }}</td>
                        <td>{{ $document['versions'] }}</td>
                        <td>{{ $document['created_at'] }}</td>
                    </tr>
                @endforeach
            @endforeach
            </tbody>
        </table>
    @elseif(isset($reportData[0]['year']) && isset($reportData[0]['documents']))
        <table class="table">
            <thead>
            <tr>
                <th>#</th>
                <th>Numéro du Dossier</th>
                <th>Numéro de Boîte</th>
                <th>Emplacement</th>
                <th>Sujet</th>
                <th>Actif</th>
                <th>Perdu</th>
                <th>Nombre de Versions</th>
                <th>Date de Création</th>
            </tr>
            </thead>
            <tbody>
            @php $counter = 1; @endphp
            @foreach($reportData as $yearGroup)
                <tr class="year">
                    <td colspan="9">Année: <span style="color: #007BFF; font-size: 20px;">{{ $yearGroup['year'] }}</span></td>
                </tr>
                @foreach($yearGroup['documents'] as $document)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $document['case_number'] ?? '' }}</td>
                        <td>{{ $document['box_number'] }}</td>
                        <td>{{ $document['location'] }}</td>
                        <td>{{ $document['subject'] }}</td>
                        <td>{{ $document['active'] }}</td>
                        <td>{{ $document['lost'] }}</td>
                        <td>{{ $document['versions'] }}</td>
                        <td>{{ $document['created_at'] }}</td>
                    </tr>
                @endforeach
            @endforeach
            </tbody>
        </table>
    @else
        <table class="table">
            <thead>
            <tr>
                <th>#</th>
                <th>Numéro du Dossier</th>
                <th>Numéro de Boîte</th>
                <th>Emplacement</th>
                <th>Sujet</th>
                <th>Actif</th>
                <th>Perdu</th>
                <th>Nombre de Versions</th>
                <th>Date de Création</th>
            </tr>
            </thead>
            <tbody>
            @php $counter = 1; @endphp
            @foreach($reportData as $document)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $document['case_number'] ?? '' }}</td>
                    <td>{{ $document['box_number'] }}</td>
                    <td>{{ $document['location'] }}</td>
                    <td>{{ $document['subject'] }}</td>
                    <td>{{ $document['active'] }}</td>
                    <td>{{ $document['lost'] }}</td>
                    <td>{{ $document['versions'] }}</td>
                    <td>{{ $document['created_at'] }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
</div>

<div class="footer">
    <div class="footer-date">
        Généré le: <?php echo date('d/m/Y H:i'); ?>
    </div>
</div>
</body>
</html>
