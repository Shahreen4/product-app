/**
 * ProductFlow - Custom jQuery & DataTables Logic
 */

$(document).ready(function () {
    // 1. Initialize jQuery DataTable on admin.php
    var $productsTable = $('#productsTable');
    if ($productsTable.length) {
        $productsTable.DataTable({
            pageLength: 10,
            lengthMenu: [5, 10, 25, 50],
            order: [[0, 'desc']],
            columnDefs: [
                { orderable: false, targets: [1, 5] } // Disable sorting on Image and Actions
            ],
            language: {
                search: '',
                searchPlaceholder: 'Search products...',
                emptyTable: 'No products found. Use the inline row below to add your first product.'
            }
        });
    }

    // 2. Populate Edit Product Modal from row button data attributes (delegated for DataTables pagination)
    $(document).on('click', '.edit-btn', function () {
        var $btn = $(this);
        $('#edit_id').val($btn.attr('data-id'));
        $('#edit_name').val($btn.attr('data-name'));
        $('#edit_price').val($btn.attr('data-price'));
        $('#edit_description').val($btn.attr('data-description'));
        $('#edit_image_preview').attr('src', $btn.attr('data-image-url'));
        $('#edit_image').val('');
    });

    // 3. Populate Delete Confirmation Modal from row button data attributes
    $(document).on('click', '.delete-btn', function () {
        var $btn = $(this);
        $('#delete_id').val($btn.attr('data-id'));
        $('#delete_product_name').text($btn.attr('data-name'));
    });

    // 4. Live quick filter on public index.php storefront
    var $publicSearch = $('#publicSearch');
    if ($publicSearch.length) {
        $publicSearch.on('input', function () {
            var query = $.trim($(this).val()).toLowerCase();
            var visibleCount = 0;

            $('.product-card-col').each(function () {
                var text = ($(this).attr('data-search') || '').toLowerCase();
                var matches = query === '' || text.indexOf(query) !== -1;
                $(this).toggleClass('d-none', !matches);
                if (matches) {
                    visibleCount++;
                }
            });

            $('#noSearchResults').toggleClass('d-none', visibleCount > 0);
        });
    }
});
