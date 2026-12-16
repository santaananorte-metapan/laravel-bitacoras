{{-- Librerías para exportar a Excel desde DataTables y la lógica compartida --}}
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
<script src="{{ asset('js/exportar-listado.js') }}?v={{ filemtime(public_path('js/exportar-listado.js')) }}"></script>
