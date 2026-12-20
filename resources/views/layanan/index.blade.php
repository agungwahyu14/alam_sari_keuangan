@extends('layouts.app')

@section('title', 'Kelola Properti')

<style>
	/* --- Custom Animations & Styles --- */
	.fade-in-up {
		animation: fadeInUp 0.7s cubic-bezier(.39,.575,.565,1) both;
	}
	@keyframes fadeInUp {
		0% { opacity: 0; transform: translateY(40px); }
		100% { opacity: 1; transform: translateY(0); }
	}
	.table-row-hover {
		transition: background 0.2s, border-left-color 0.2s;
	}
	.table-row-hover:hover {
		background: #f0fdf4;
		border-left: 4px solid #22c55e;
	}
	.modal-content-enhanced {
		border: 0;
		box-shadow: 0 8px 32px rgba(0,0,0,0.18);
		border-radius: 1rem;
		padding: 0;
	}
	.modal-header {
		padding: 1.25rem 1.5rem 1rem 1.5rem;
		border-bottom: 1px solid #f3f4f6;
		display: flex;
		align-items: center;
		justify-content: space-between;
	}
	.modal-title {
		font-size: 1.25rem;
		font-weight: 700;
	}
	.btn-close {
		background: none;
		border: none;
		font-size: 1.5rem;
		color: #888;
		cursor: pointer;
		transition: color 0.2s;
	}
	.btn-close:hover {
		color: #222;
	}
	.modal-body {
		padding: 1.5rem;
	}
	.modal-footer {
		padding: 1rem 1.5rem;
		border-top: 1px solid #f3f4f6;
		display: flex;
		justify-content: flex-end;
		gap: 0.75rem;
	}
	.btn-cta {
		background: linear-gradient(to right, #22c55e, #16a34a);
		color: #fff;
		font-weight: bold;
		box-shadow: 0 2px 8px rgba(34,197,94,0.15);
		border-radius: 0.5rem;
		padding: 0.5rem 1.5rem;
		transition: background 0.2s;
	}
	.btn-cta:hover {
		background: linear-gradient(to right, #16a34a, #166534);
	}
	.btn-secondary {
		background: #f3f4f6;
		color: #222;
		border-radius: 0.5rem;
		font-weight: 500;
		padding: 0.5rem 1.5rem;
		transition: background 0.2s;
	}
	.btn-secondary:hover {
		background: #e5e7eb;
	}
	input:focus, select:focus {
		outline: none;
		box-shadow: 0 0 0 2px #22c55e;
		border-color: #22c55e;
		transition: box-shadow 0.2s;
	}
</style>

@section('content')
<div class="container mx-auto py-8 fade-in-up">
	<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
		<h1 class="text-2xl font-bold">Kelola Properti</h1>
		@if(auth()->user()->role === 'admin')
			<button onclick="openModal('create')" class="btn-cta w-full sm:w-auto">
				<i class="fas fa-plus mr-2"></i> Tambah Properti
			</button>
		@endif
	</div>
	<div class="bg-white rounded-lg shadow-lg p-4 sm:p-6" style="box-shadow: 0 4px 24px rgba(34,197,94,0.08);">
		<div class="overflow-x-auto">
			<table id="services-table" class="min-w-full table-auto border">
				<thead class="bg-gray-100">
					<tr>
						<th class="px-4 py-2 border">Nama Properti</th>
						<th class="px-4 py-2 border">Tipe</th>
						<th class="px-4 py-2 border">Lokasi</th>
						<th class="px-4 py-2 border">Harga</th>
						<th class="px-4 py-2 border">Status</th>
						@if(auth()->user()->role === 'admin')
							<th class="px-4 py-2 border">Aksi</th>
						@endif
					</tr>
				</thead>
				<tbody></tbody>
			</table>
		</div>
	</div>
</div>

<!-- Modal Tambah/Edit Layanan -->
<div id="service-modal" class="fixed inset-0 z-[99999] hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
	<!-- Backdrop -->
	<div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
		<!-- Backdrop Element -->
		<div class="fixed inset-0 bg-gray-900 bg-opacity-75 transition-opacity" aria-hidden="true"></div>

		<!-- This element is to trick the browser into centering the modal contents. -->
		<span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

		<!-- Modal Panel -->
		<div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
			<!-- Modal Header -->
			<div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4 border-b border-gray-200">
				<div class="flex items-center justify-between">
					<h3 class="text-lg leading-6 font-medium text-gray-900" id="modal-title">
						Tambah Properti Baru
					</h3>
					<button type="button" class="text-gray-400 bg-white hover:text-gray-500 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500" onclick="closeModal()">
						<span class="sr-only">Close</span>
						<!-- Heroicon name: outline/x -->
						<svg class="h-6 w-6" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
							<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
						</svg>
					</button>
				</div>
			</div>

			<!-- Modal Body -->
			<form id="service-form" class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
				@csrf
				<input type="hidden" name="_method" id="_method" value="POST">
				<div class="space-y-4">
					<div>
						<label for="name" class="block font-semibold mb-2">Nama Properti</label>
						<input type="text" name="name" id="name" required class="w-full border rounded px-3 py-2" placeholder="e.g., Rumah Minimalis Modern">
					</div>
					<div>
						<label for="property_type" class="block font-semibold mb-2">Tipe Properti</label>
						<select name="property_type" id="property_type" required class="w-full border rounded px-3 py-2">
							<option value="">-- Pilih Tipe --</option>
							<option value="rumah">Rumah</option>
							<option value="tanah">Tanah</option>
							<option value="ruko">Ruko</option>
							<option value="apartemen">Apartemen</option>
							<option value="villa">Villa</option>
							<option value="gudang">Gudang</option>
						</select>
					</div>
					<div>
						<label for="location" class="block font-semibold mb-2">Lokasi</label>
						<input type="text" name="location" id="location" class="w-full border rounded px-3 py-2" placeholder="e.g., Bandung, Jawa Barat">
					</div>
					<div>
						<label for="price" class="block font-semibold mb-2">Harga (Rp)</label>
						<div class="relative">
							<span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-gray-500 font-semibold">Rp</span>
							<input type="text" inputmode="numeric" autocomplete="off" data-rupiah name="price" id="price" required class="w-full border rounded pl-10 pr-3 py-2" placeholder="0">
						</div>
					</div>
					<div>
						<label class="inline-flex items-center gap-2 cursor-pointer select-none">
							<input type="checkbox" name="requires_notary" id="requires_notary" value="1" class="rounded border-gray-300 text-green-600 focus:ring-green-500">
							<span class="font-semibold text-gray-700">Memerlukan Biaya Notaris / Legalisasi</span>
						</label>
					</div>
					<div id="notary-fee-wrapper" style="display: none;">
						<label for="notary_fee" class="block font-semibold mb-2">Biaya Notaris / Legalisasi (Rp)</label>
						<div class="relative">
							<span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-gray-500 font-semibold">Rp</span>
							<input type="text" inputmode="numeric" autocomplete="off" data-rupiah name="notary_fee" id="notary_fee" class="w-full border rounded pl-10 pr-3 py-2" placeholder="0">
						</div>
						<small class="text-gray-500 text-xs">Biaya legalisasi & notaris di luar harga properti.</small>
					</div>
					<div>
						<label for="status" class="block font-semibold mb-2">Status</label>
						<select name="status" id="status" required class="w-full border rounded px-3 py-2">
							<option value="available">Tersedia</option>
							<option value="pending">Pending</option>
							<option value="sold">Terjual</option>
						</select>
					</div>
					<div>
						<label for="description" class="block font-semibold mb-2">Deskripsi</label>
						<textarea name="description" id="description" rows="3" class="w-full border rounded px-3 py-2" placeholder="Deskripsi properti (opsional)"></textarea>
					</div>
				</div>
			</form>

			<!-- Modal Footer -->
			<div class="bg-gray-100 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
				<!-- Simpan Button -->
				<button type="submit" form="service-form" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-gradient-to-r from-green-500 to-green-600 hover:from-green-600 hover:to-green-700 text-base font-medium text-white focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500 sm:ml-3 sm:w-auto sm:text-sm transition-colors duration-200">
					<i class="fas fa-save mr-2"></i>
					Simpan
				</button>
				<!-- Batal Button -->
				<button type="button" onclick="closeModal()" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-100 focus:outline-none sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">
					Batal
				</button>
			</div>
		</div>
	</div>
</div>
@endsection

@push('scripts')
<!-- SweetAlert Helper -->
<script src="{{ asset('js/sweetalert-helper.js') }}"></script>
<!-- jQuery & DataTables CDN -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css" />

<script>
    $(document).ready(function() {
        let table;
        
        // --- DataTables Initialization ---
        table = $('#services-table').DataTable({
            ajax: {
                url: "{{ route('layanan.data') }}",
                dataSrc: 'data',
                error: function(xhr, error, code) {
                    console.error("DataTables AJAX Error:", error);
                    console.error("Status:", xhr.status);
                    console.error("Response:", xhr.responseText);
                    showNotification('Gagal memuat data layanan. Periksa console untuk detail.', 'error');
                }
            },
            columns: [
                {
                    data: 'name',
                    name: 'name'
                },
                { 
                    data: 'property_type', 
                    name: 'property_type',
                    render: function(data) {
                        const typeMap = {
                            'rumah': '<span class="px-2 py-1 bg-blue-100 text-blue-800 rounded">Rumah</span>',
                            'tanah': '<span class="px-2 py-1 bg-green-100 text-green-800 rounded">Tanah</span>',
                            'ruko': '<span class="px-2 py-1 bg-purple-100 text-purple-800 rounded">Ruko</span>',
                            'apartemen': '<span class="px-2 py-1 bg-yellow-100 text-yellow-800 rounded">Apartemen</span>',
                            'villa': '<span class="px-2 py-1 bg-pink-100 text-pink-800 rounded">Villa</span>',
                            'gudang': '<span class="px-2 py-1 bg-gray-100 text-gray-800 rounded">Gudang</span>'
                        };
                        return typeMap[data] || data;
                    }
                },
                { 
                    data: 'location', 
                    name: 'location',
                    render: function(data) {
                        return data || '<span class="text-gray-400">-</span>';
                    }
                },
                { 
                    data: 'price', 
                    name: 'price',
                    render: function(data, type, row) {
                        let html = `<span class="font-bold text-green-600">Rp${parseInt(data).toLocaleString('id-ID')}</span>`;
                        if (row.requires_notary && parseInt(row.notary_fee) > 0) {
                            html += `<div class="text-xs text-purple-700 mt-0.5">Notaris: Rp${parseInt(row.notary_fee).toLocaleString('id-ID')}</div>`;
                        }
                        return html;
                    }
                },
                { 
                    data: 'status', 
                    name: 'status',
                    render: function(data) {
                        const statusMap = {
                            'available': '<span class="px-2 py-1 bg-green-100 text-green-800 rounded font-semibold">Tersedia</span>',
                            'pending': '<span class="px-2 py-1 bg-yellow-100 text-yellow-800 rounded font-semibold">Pending</span>',
                            'sold': '<span class="px-2 py-1 bg-red-100 text-red-800 rounded font-semibold">Terjual</span>'
                        };
                        return statusMap[data] || data;
                    }
                }
                @if(auth()->user()->role === 'admin')
                ,{ 
                    data: 'id', 
                    name: 'id',
                    orderable: false,
                    searchable: false,
                    render: function(id) {
                        return `
                            <button class="bg-blue-500 text-white px-3 py-1 rounded hover:bg-blue-600 mr-2" onclick="openModal('edit', ${id})">
                                <i class='fas fa-edit'></i>
                            </button>
                            <button class="bg-red-500 text-white px-3 py-1 rounded hover:bg-red-600" onclick="deleteService(${id})">
                                <i class='fas fa-trash'></i>
                            </button>
                        `;
                    }
                }
                @endif
            ],
            createdRow: function(row) {
                $(row).addClass('table-row-hover');
            },
            language: {
                processing: "Sedang memproses...",
                search: "Cari:",
                lengthMenu: "Tampilkan _MENU_ entri",
                info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ entri",
                infoEmpty: "Menampilkan 0 sampai 0 dari 0 entri",
                infoFiltered: "(disaring dari _MAX_ total entri)",
                infoPostFix: "",
                loadingRecords: "Sedang memuat...",
                zeroRecords: "Tidak ada data yang cocok ditemukan",
                emptyTable: "Tidak ada data yang tersedia pada tabel",
                paginate: {
                    first: "Pertama",
                    previous: "Sebelumnya",
                    next: "Selanjutnya",
                    last: "Terakhir"
                },
                aria: {
                    sortAscending: ": aktifkan untuk mengurutkan kolom secara ascending",
                    sortDescending: ": aktifkan untuk mengurutkan kolom secara descending"
                }
            }
        });

        // --- Modal and Form Logic ---
        window.openModal = function(mode, id = null) {
            resetForm();
            if (mode === 'create') {
                $('#modal-title').text('Tambah Properti Baru');
                $('#_method').val('POST');
                $('#service-form').removeAttr('action');
            } else {
                $('#modal-title').text('Edit Properti');
                $('#_method').val('PUT');
                $('#service-form').attr('action', `{{ url('layanan') }}/${id}`);
                fetchServiceData(id);
            }
            $('#service-modal').removeClass('hidden');
        };

        window.closeModal = function() {
            $('#service-modal').addClass('hidden');
        };

        function toggleNotaryFeeField() {
            const checked = $('#requires_notary').is(':checked');
            if (checked) {
                $('#notary-fee-wrapper').show();
                $('#notary_fee').prop('required', true);
            } else {
                $('#notary-fee-wrapper').hide();
                $('#notary_fee').prop('required', false).val('');
            }
        }

        $('#requires_notary').on('change', toggleNotaryFeeField);

        window.resetForm = function() {
            $('#service-form')[0].reset();
            toggleNotaryFeeField();
            // Clear error messages and styling
            $('.error-message').remove();
            $('.border-red-500').removeClass('border-red-500');
        };

        // --- Fetch Service Data for Edit ---
        window.fetchServiceData = function(id) {
            $.get(`{{ url('layanan') }}/${id}/edit`)
                .done(function(data) {
                    console.log('Service data received:', data); // Debug log
                    $('#name').val(data.name || '');
                    $('#property_type').val(data.property_type || 'rumah');
                    $('#location').val(data.location || '');
                    $('#price').val(data.price !== null && data.price !== undefined ? window.formatRupiahDigits(data.price) : '');
                    $('#requires_notary').prop('checked', Boolean(data.requires_notary));
                    toggleNotaryFeeField();
                    $('#notary_fee').val(data.requires_notary && data.notary_fee ? window.formatRupiahDigits(data.notary_fee) : '');
                    $('#status').val(data.status || 'available');
                    $('#description').val(data.description || '');
                })
                .fail(function(xhr, status, error) {
                    console.error('Error fetching service data:', xhr);
                    console.error('Status:', status);
                    console.error('Error:', error);
                    console.error('Response:', xhr.responseText);
                    showNotification('Error loading property data: ' + error, 'error');
                });
        };

        // --- Form Submission ---
        $('#service-form').on('submit', function(e) {
            e.preventDefault();
            const mode = $('#_method').val() === 'PUT' ? 'edit' : 'create';
            let url = mode === 'create'
                ? '{{ route('layanan.store') }}'
                : $('#service-form').attr('action');
            let method = mode === 'create' ? 'POST' : 'PUT';
            const formData = $(this).serialize();
            
            console.log('Form submission:', { mode, url, method, formData }); // Debug log
            
            // Clear previous error messages
            $('.error-message').remove();
            $('.border-red-500').removeClass('border-red-500');
            
            $.ajax({
                url: url,
                type: method,
                data: formData,
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(res) {
                    console.log('Success response:', res); // Debug log
                    $('#service-modal').addClass('hidden');
                    showNotification(res.message || 'Properti berhasil disimpan!', 'success');
                    table.ajax.reload();
                },
                error: function(xhr) {
                    console.error('Form submission error:', xhr); // Debug log
                    console.error('Status:', xhr.status);
                    console.error('Response:', xhr.responseText);
                    
                    if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                        // Display validation errors
                        const errors = xhr.responseJSON.errors;
                        for (const field in errors) {
                            const errorMessages = errors[field];
                            const inputElement = $(`[name="${field}"]`);
                            
                            // Add red border to input
                            inputElement.addClass('border-red-500');
                            
                            // Add error message
                            const errorText = errorMessages[0]; // Show first error message
                            const errorDiv = `<div class="error-message text-red-500 text-sm mt-1">${errorText}</div>`;
                            const container = inputElement.closest('.relative').length ? inputElement.closest('.relative').parent() : inputElement.closest('div');
                            container.append(errorDiv);
                        }
                        showNotification('Mohon periksa input Anda.', 'error');
                    } else {
                        console.error('Ajax error:', xhr.responseText);
                        showNotification('Gagal menyimpan properti', 'error');
                    }
                }
            });
        });

        // --- Delete Handler ---
        window.deleteService = function(id) {
            Swal.fire({
                title: 'Yakin ingin menghapus properti ini?',
                text: 'Tindakan ini tidak dapat dibatalkan.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#22c55e',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Ya, hapus!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: `{{ url('layanan') }}/${id}`,
                        type: 'DELETE',
                        data: {
                            _token: '{{ csrf_token() }}'
                        },
                        success: function(res) {
                            showNotification(res.message || 'Properti berhasil dihapus!', 'success');
                            table.ajax.reload();
                        },
                        error: function(xhr) {
                            console.error('Delete error:', xhr);
                            console.error('Response:', xhr.responseText);
                            showNotification('Gagal menghapus properti', 'error');
                        }
                    });
                }
            });
        };
    });

    // --- Laravel Flash Message Toast ---
    @if(session('success'))
        showNotification('{{ session('success') }}', 'success');
    @endif
</script>
@endpush