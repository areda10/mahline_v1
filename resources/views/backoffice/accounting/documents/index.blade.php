@extends('layouts.admin')

@section('title', 'Pièces justificatives comptables')

@section('content')
<div class="container">
    <div class="page-header">
        <div>
            <h1>Pièces justificatives comptables</h1>
            <p class="muted">Coopérative : {{ $cooperative->name }}</p>
        </div>
        <a class="button button-secondary" href="{{ route('backoffice.accounting.index', $cooperative->getKey()) }}">Configuration comptable</a>
    </div>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-error" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    @if ($canManageDocuments)
    <section class="card">
        <h2>Enregistrer une pièce</h2>
        <p class="muted">Les fichiers sont stockés sur le disque privé. Formats acceptés : PDF, JPG et PNG (10 Mo maximum).</p>
        <form method="POST" action="{{ route('backoffice.accounting.documents.store', $cooperative->getKey()) }}" enctype="multipart/form-data">
            @csrf
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:14px">
                <div class="field">
                    <label for="documentable-type">Objet comptable</label>
                    <select id="documentable-type" name="documentable_type" required>
                        @foreach($documentableTypes as $type => $label)
                            <option value="{{ $type }}" @selected(old('documentable_type') === $type)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="documentable-id">Identifiant ULID de l’objet</label>
                    <input id="documentable-id" name="documentable_id" value="{{ old('documentable_id') }}" maxlength="26" required>
                </div>
                <div class="field">
                    <label for="document-type">Type de pièce</label>
                    <select id="document-type" name="document_type" required>
                        <option value="invoice">Facture</option>
                        <option value="receipt">Reçu</option>
                        <option value="bank_statement">Relevé bancaire</option>
                        <option value="contract">Contrat</option>
                        <option value="tax_document">Document fiscal</option>
                        <option value="purchase_order">Bon de commande</option>
                        <option value="delivery_note">Bon de livraison</option>
                        <option value="other">Autre</option>
                    </select>
                </div>
                <div class="field"><label for="document-reference">Référence</label><input id="document-reference" name="reference" value="{{ old('reference') }}" maxlength="120"></div>
                <div class="field"><label for="document-date">Date du document</label><input id="document-date" type="date" name="document_date" value="{{ old('document_date') }}"></div>
                <div class="field"><label for="document-file">Fichier justificatif</label><input id="document-file" type="file" name="file" accept=".pdf,.jpg,.jpeg,.png" required></div>
            </div>
            <div class="field">
                <label for="document-description">Description</label>
                <textarea id="document-description" name="description" minlength="5" maxlength="2000" required>{{ old('description') }}</textarea>
            </div>
            <button class="button" type="submit">Enregistrer la pièce</button>
        </form>
    </section>
    @endif

    <section class="card">
        <div class="page-header">
            <div><h2>Registre des pièces</h2><p class="muted">{{ $documents->total() }} pièce(s) enregistrée(s)</p></div>
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Date</th><th>Type</th><th>Référence</th><th>Description</th><th>Objet lié</th><th>Fichier</th></tr></thead>
                <tbody>
                @forelse($documents as $document)
                    @php($media = $document->media->first())
                    <tr>
                        <td>{{ $document->document_date?->format('d/m/Y') ?? $document->created_at?->format('d/m/Y') }}</td>
                        <td>{{ str_replace('_', ' ', ucfirst($document->document_type)) }}</td>
                        <td>{{ $document->reference ?? '—' }}</td>
                        <td>{{ $document->description }}</td>
                        <td>{{ class_basename($document->documentable_type) }} · {{ $document->documentable_id }}</td>
                        <td>
                            @if($media)
                                <a href="{{ route('media.private', $media->getKey()) }}">Consulter le fichier</a>
                                <span class="muted">({{ number_format($media->size / 1024, 0, ',', ' ') }} Ko)</span>
                            @else
                                <span class="muted">Fichier indisponible</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty">Aucune pièce justificative enregistrée.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $documents->links() }}
    </section>
</div>
@endsection
