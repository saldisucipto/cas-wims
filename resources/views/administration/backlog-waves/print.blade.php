<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Backlog Wave Order - Print - WIMS</title>
    @vite(['resources/css/app.css'])
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 18px;
            color: #0f172a;
            background: #f8fafc;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            font-size: 12px;
        }

        .print-container {
            max-width: 210mm;
            margin: 0 auto;
        }

        .print-header {
            border-bottom: 2px solid #0f172a;
            padding-bottom: 10px;
            margin-bottom: 14px;
            text-align: center;
        }

        .print-header .company {
            font-size: 15px;
            font-weight: 800;
            letter-spacing: 0.4px;
            text-transform: uppercase;
        }

        .print-header .title {
            margin-top: 4px;
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .print-meta {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 12px;
            color: #475569;
            font-size: 11px;
        }

        .toolbar {
            display: flex;
            justify-content: flex-end;
            gap: 8px;
            margin-bottom: 12px;
        }

        .toolbar button,
        .toolbar a {
            border: 1px solid #cbd5e1;
            background: #fff;
            border-radius: 8px;
            padding: 8px 14px;
            color: #0f172a;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
        }

        .toolbar .primary {
            background: #1d4ed8;
            border-color: #1d4ed8;
            color: #fff;
        }

        .pick-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .pick-table thead {
            display: table-header-group;
        }

        .pick-table th,
        .pick-table td {
            border: 1px solid #94a3b8;
            padding: 5px 6px;
            vertical-align: middle;
            word-wrap: break-word;
        }

        .pick-table th {
            background: #f1f5f9;
            font-size: 10px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            text-align: center;
        }

        .pick-table tbody tr {
            break-inside: avoid;
            page-break-inside: avoid;
            cursor: default;
        }

        .pick-table tbody tr:hover {
            background: #eff6ff;
        }

        .pick-table tbody td {
            height: 30mm;
            font-size: 11px;
        }

        .col-queue {
            width: 12mm;
            text-align: center;
            font-weight: 700;
        }

        .col-qr {
            width: 32mm;
        }

        .col-wave {
            width: 38mm;
        }

        .col-date {
            width: 28mm;
        }

        .col-status {
            width: 24mm;
            text-align: center;
        }

        .col-picker {
            width: 40mm;
        }

        .qr {
            width: 28mm;
            min-height: 28mm;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .qr img,
        .qr canvas {
            width: 28mm !important;
            height: 28mm !important;
        }

        .wave-number {
            font-size: 12px;
            font-weight: 800;
            letter-spacing: 0.2px;
        }

        .wave-meta {
            margin-top: 3px;
            font-size: 10px;
            color: #475569;
        }

        .status-pill {
            display: inline-block;
            border-radius: 999px;
            background: #dcfce7;
            color: #166534;
            padding: 1px 8px;
            font-size: 10px;
            font-weight: 700;
        }

        .picker-cell {
            position: relative;
            background: #fff;
        }

        .picker-input {
            width: 100%;
            height: 24mm;
            border: 0;
            border-bottom: 1px solid #94a3b8;
            background: transparent;
            padding: 2px 4px 12px;
            color: #0f172a;
            font: inherit;
            font-size: 13px;
            font-weight: 600;
        }

        .picker-status {
            position: absolute;
            right: 7px;
            bottom: 3px;
            color: #64748b;
            font-size: 9px;
            font-weight: 700;
        }

        .picker-status[data-state='saving'] {
            color: #1d4ed8;
        }

        .picker-status[data-state='saved'] {
            color: #15803d;
        }

        .picker-status[data-state='error'] {
            color: #b91c1c;
        }

        .picker-input::placeholder {
            color: #94a3b8;
            font-style: italic;
            font-weight: 400;
        }

        .picker-input:focus {
            outline: 2px solid #1d4ed8;
            outline-offset: 2px;
            border-bottom-color: #1d4ed8;
        }

        .empty {
            border: 1px dashed #cbd5e1;
            border-radius: 8px;
            padding: 24px;
            text-align: center;
            color: #64748b;
        }

        .modal-overlay {
            position: fixed;
            inset: 0;
            z-index: 50;
            display: none;
            align-items: center;
            justify-content: center;
            background: rgb(15 23 42 / 0.55);
            padding: 16px;
        }

        .modal-overlay.is-open {
            display: flex;
        }

        .modal-panel {
            width: min(920px, 100%);
            max-height: 90vh;
            overflow-y: auto;
            border-radius: 14px;
            background: #fff;
            box-shadow: 0 24px 60px rgb(15 23 42 / 0.32);
        }

        .modal-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            border-bottom: 1px solid #e2e8f0;
            padding: 16px 18px;
        }

        .modal-kicker {
            color: #1d4ed8;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .modal-title {
            margin: 2px 0 0;
            font-size: 20px;
            font-weight: 800;
        }

        .modal-close {
            border: 0;
            background: #f1f5f9;
            border-radius: 999px;
            width: 34px;
            height: 34px;
            color: #475569;
            cursor: pointer;
            font-size: 20px;
            line-height: 1;
        }

        .modal-close:hover {
            background: #e2e8f0;
            color: #0f172a;
        }

        .modal-body {
            display: grid;
            grid-template-columns: 150px minmax(0, 1fr);
            gap: 18px;
            padding: 18px;
        }

        .modal-qr-wrap {
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 10px;
            text-align: center;
            align-self: start;
        }

        .modal-qr {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 128px;
        }

        .modal-qr img,
        .modal-qr canvas {
            width: 128px !important;
            height: 128px !important;
        }

        .modal-qr-caption {
            margin-top: 6px;
            color: #64748b;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }

        .detail-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px 18px;
        }

        .detail-item {
            border-bottom: 1px dashed #e2e8f0;
            padding-bottom: 6px;
            min-width: 0;
        }

        .detail-label {
            display: block;
            color: #64748b;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.4px;
            text-transform: uppercase;
        }

        .detail-value {
            display: block;
            margin-top: 2px;
            color: #0f172a;
            font-size: 12px;
            font-weight: 600;
            overflow-wrap: anywhere;
        }

        @media print {
            body {
                background: #fff;
                padding: 0;
            }

            .toolbar {
                display: none;
            }

            .print-container {
                max-width: none;
            }

            .picker-input {
                border-bottom: 1px solid #0f172a;
            }

            .picker-input::placeholder,
            .picker-status {
                display: none;
            }

            .modal-overlay {
                display: none !important;
            }
        }
    </style>
</head>

<body>
    <div class="print-container">
        <div class="toolbar">
            <a href="{{ route('administration.backlog-waves.index', array_filter($filters)) }}">Back</a>
            <button type="button" class="primary" id="printButton">Print</button>
        </div>

        <header class="print-header">
            <p class="company">PT. Cipta Aneka Servis</p>
            <p class="title">Backlog Wave Order - Allocated Queue</p>
        </header>

        <div class="print-meta">
            <span>Total wave: <strong>{{ number_format($waves->count()) }}</strong></span>
            <span>Printed at: <strong>{{ $printedAt->format('d M Y H:i:s') }}</strong></span>
        </div>

        @if ($waves->isEmpty())
            <div class="empty">Tidak ada wave dengan status Allocated.</div>
        @else
            <table class="pick-table">
                <thead>
                    <tr>
                        <th class="col-queue">No</th>
                        <th class="col-qr">Barcode</th>
                        <th class="col-wave">Wave</th>
                        <th class="col-date">Tanggal / Jam</th>
                        <th class="col-status">Status</th>
                        <th>Description</th>
                        <th class="col-picker">Nama Picker</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($waves as $index => $wave)
                        @php
                            $details = [
                                'Queue' => $index + 1,
                                'Wave No' => $wave->wave_no,
                                'Goods Owner' => $wave->goods_owner,
                                'Add Time' => $wave->add_time?->format('d M Y H:i:s'),
                                'Wave Status' => $wave->wave_status,
                                'Description' => $wave->description,
                                'Release Status' => $wave->release_status,
                                'Priority' => $wave->priority,
                                'Wave Rule' => $wave->wave_rule,
                                'Wave Group No' => $wave->wave_group_no,
                                'Order Type' => $wave->order_type,
                                'Add Who' => $wave->add_who,
                                'Carrier ID' => $wave->carrier_id,
                                'Task Dispatch Flag' => $wave->task_dispatch_flag,
                                'Warehouse ID' => $wave->warehouse_id,
                                'Cross Area' => $wave->cross_area,
                                'Transportation' => $wave->transportation,
                                'Route' => $wave->route,
                                'UDF01' => $wave->udf01,
                                'UDF02' => $wave->udf02,
                                'UDF03' => $wave->udf03,
                                'UDF04' => $wave->udf04,
                                'UDF05' => $wave->udf05,
                            ];
                        @endphp
                        <tr class="wave-row" data-wave="{{ $wave->wave_no }}"
                            data-detail="{{ json_encode($details) }}">
                            <td class="col-queue">{{ $index + 1 }}</td>
                            <td class="col-qr">
                                <div class="qr" data-wave="{{ $wave->wave_no }}"></div>
                            </td>
                            <td class="col-wave">
                                <p class="wave-number">{{ $wave->wave_no }}</p>
                                <p class="wave-meta">Goods Owner: {{ $wave->goods_owner ?? '-' }}</p>
                            </td>
                            <td class="col-date">
                                <p>{{ $wave->add_time?->format('d M Y') ?? '-' }}</p>
                                <p class="wave-meta">{{ $wave->add_time?->format('H:i:s') ?? '-' }}</p>
                            </td>
                            <td class="col-status">
                                <span class="status-pill">{{ $wave->wave_status ?? '-' }}</span>
                            </td>
                            <td>{{ $wave->description ?? '-' }}</td>
                            <td class="picker-cell">
                                <input type="text" class="picker-input" placeholder="Nama picker"
                                    value="{{ $wave->picker_name }}" data-wave="{{ $wave->wave_no }}"
                                    data-save-url="{{ route('administration.backlog-waves.picker', $wave) }}"
                                    data-last-saved="{{ $wave->picker_name }}" autocomplete="off">
                                <span class="picker-status" data-picker-status></span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="modal-overlay" id="waveModal" aria-hidden="true">
        <div class="modal-panel" role="dialog" aria-modal="true" aria-labelledby="waveModalTitle">
            <div class="modal-head">
                <div>
                    <p class="modal-kicker">Wave Detail</p>
                    <h2 class="modal-title" id="waveModalTitle">-</h2>
                </div>
                <button type="button" class="modal-close" id="waveModalClose" aria-label="Close">×</button>
            </div>
            <div class="modal-body">
                <div class="modal-qr-wrap">
                    <div class="modal-qr" id="waveModalQr"></div>
                    <p class="modal-qr-caption">Wave Barcode</p>
                </div>
                <div class="detail-grid" id="waveModalDetails"></div>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var overlay = document.getElementById('waveModal');
            var panel = overlay.querySelector('.modal-panel');
            var title = document.getElementById('waveModalTitle');
            var modalQr = document.getElementById('waveModalQr');
            var detailGrid = document.getElementById('waveModalDetails');
            var closeButton = document.getElementById('waveModalClose');
            var printButton = document.getElementById('printButton');
            var rows = document.querySelectorAll('.wave-row');
            var hoverTimer = null;
            var pickerTimers = new Map();
            var csrfToken = document.querySelector('meta[name="csrf-token"]');
            csrfToken = csrfToken ? csrfToken.getAttribute('content') : '';

            function setPickerStatus(input, message, state) {
                var status = input.parentElement.querySelector('[data-picker-status]');

                if (!status) {
                    return;
                }

                status.textContent = message;
                status.dataset.state = state || '';
            }

            function savePicker(input) {
                var value = input.value.trim();

                if (value === (input.dataset.lastSaved || '')) {
                    setPickerStatus(input, '', '');

                    return;
                }

                if (input.dataset.saving === 'true') {
                    input.dataset.queued = 'true';

                    return;
                }

                input.dataset.saving = 'true';
                setPickerStatus(input, 'Menyimpan...', 'saving');

                fetch(input.dataset.saveUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify({
                            picker_name: value
                        }),
                    })
                    .then(function(response) {
                        if (!response.ok) {
                            throw new Error('Save failed');
                        }

                        return response.json();
                    })
                    .then(function() {
                        input.dataset.lastSaved = value;
                        setPickerStatus(input, 'Tersimpan', 'saved');

                        setTimeout(function() {
                            var status = input.parentElement.querySelector('[data-picker-status]');

                            if (status && status.dataset.state === 'saved') {
                                status.textContent = '';
                                status.dataset.state = '';
                            }
                        }, 1800);
                    })
                    .catch(function() {
                        setPickerStatus(input, 'Gagal disimpan', 'error');
                    })
                    .finally(function() {
                        input.dataset.saving = 'false';

                        if (input.dataset.queued === 'true') {
                            input.dataset.queued = 'false';
                            savePicker(input);
                        }
                    });
            }

            function renderQr(element, value) {
                element.innerHTML = '';

                if (typeof QRCode === 'undefined') {
                    return;
                }

                new QRCode(element, {
                    text: value,
                    width: 128,
                    height: 128,
                    correctLevel: QRCode.CorrectLevel.M,
                });
            }

            function closeModal() {
                overlay.classList.remove('is-open');
                overlay.setAttribute('aria-hidden', 'true');
            }

            function openModal(row) {
                var details = {};

                try {
                    details = JSON.parse(row.dataset.detail || '{}');
                } catch (error) {
                    details = {};
                }

                var pickerInput = row.querySelector('.picker-input');
                var pickerName = pickerInput && pickerInput.value.trim() !== '' ? pickerInput.value.trim() : '-';

                details['Nama Picker'] = pickerName;

                title.textContent = row.dataset.wave || '-';
                detailGrid.innerHTML = '';

                Object.keys(details).forEach(function(key) {
                    var value = details[key];
                    var item = document.createElement('div');
                    var label = document.createElement('span');
                    var text = document.createElement('span');

                    item.className = 'detail-item';
                    label.className = 'detail-label';
                    text.className = 'detail-value';
                    label.textContent = key;
                    text.textContent = value === null || value === undefined || value === '' ? '-' : value;
                    item.appendChild(label);
                    item.appendChild(text);
                    detailGrid.appendChild(item);
                });

                renderQr(modalQr, row.dataset.wave || '');
                overlay.classList.add('is-open');
                overlay.setAttribute('aria-hidden', 'false');
            }

            function scheduleModal(row) {
                clearTimeout(hoverTimer);
                hoverTimer = setTimeout(function() {
                    openModal(row);
                }, 220);
            }

            function cancelModal() {
                clearTimeout(hoverTimer);
            }

            document.querySelectorAll('.qr[data-wave]').forEach(function(element) {
                renderQr(element, element.dataset.wave);
            });

            rows.forEach(function(row) {
                row.addEventListener('mouseover', function(event) {
                    if (event.target.closest('.picker-cell')) {
                        cancelModal();

                        return;
                    }

                    scheduleModal(row);
                });

                row.addEventListener('mouseleave', cancelModal);
            });

            document.querySelectorAll('.picker-input').forEach(function(input) {
                input.addEventListener('focus', function() {
                    cancelModal();
                    closeModal();
                });

                input.addEventListener('input', function() {
                    clearTimeout(pickerTimers.get(input));
                    setPickerStatus(input, 'Menunggu...', 'saving');
                    pickerTimers.set(input, setTimeout(function() {
                        savePicker(input);
                    }, 600));
                });

                input.addEventListener('change', function() {
                    clearTimeout(pickerTimers.get(input));
                    savePicker(input);
                });

                input.addEventListener('blur', function() {
                    clearTimeout(pickerTimers.get(input));
                    savePicker(input);
                });
            });

            closeButton.addEventListener('click', closeModal);
            panel.addEventListener('mouseleave', closeModal);
            overlay.addEventListener('click', function(event) {
                if (event.target === overlay) {
                    closeModal();
                }
            });

            document.addEventListener('keydown', function(event) {
                if (event.key === 'Escape') {
                    closeModal();
                }
            });

            printButton.addEventListener('click', function() {
                closeModal();

                document.querySelectorAll('.picker-input').forEach(function(input) {
                    clearTimeout(pickerTimers.get(input));
                    savePicker(input);
                });

                window.print();
            });
        });
    </script>
</body>

</html>