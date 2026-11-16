var categoryTableElement = document.getElementById('categories-table');

if (categoryTableElement) {
    var categoryTable = new DataTable(categoryTableElement, {
        paging: false,
        searching: false,
        info: false,
        autoWidth: false,
        order: [[0, 'asc']],
        columnDefs: [
            { targets: 0, visible: false },
            { targets: '_all', orderable: false }
        ],
        rowReorder: {
            dataSrc: 0,
            selector: '.category-grip'
        },
        language: {
            emptyTable: 'Henüz kategori eklenmemiş.',
            zeroRecords: 'Kategori bulunamadı.'
        }
    });

    var categoryOrderStatus = document.getElementById('category-order-status');
    var categoryOrderSaving = false;
    var savedCategoryOrder = getCategoryOrder();

    function getCategoryOrder() {
        return categoryTable.rows({ order: 'applied' }).nodes().toArray().map(function (row) {
            return Number(row.dataset.categoryId);
        });
    }

    function setCategoryOrder(ids) {
        categoryTable.rows().every(function () {
            var data = this.data();
            data[0] = ids.indexOf(Number(this.node().dataset.categoryId)) + 1;
            this.data(data);
        });

        categoryTable.order([[0, 'asc']]).draw(false);
    }

    function setCategoryOrderBusy(busy) {
        categoryOrderSaving = busy;
        categoryTableElement.setAttribute('aria-busy', String(busy));
        categoryTable.rowReorder.enable(! busy);
        categoryTableElement.querySelectorAll('button').forEach(function (button) {
            button.disabled = busy;
        });
    }

    async function saveCategoryOrder() {
        var ids = getCategoryOrder();

        if (categoryOrderSaving || ids.join(',') === savedCategoryOrder.join(',')) {
            return;
        }

        setCategoryOrderBusy(true);
        categoryOrderStatus.className = 'small mb-0 mt-1 text-body-secondary';
        categoryOrderStatus.textContent = 'Sıralama kaydediliyor...';

        try {
            var response = await fetch(categoryTableElement.dataset.reorderUrl, {
                method: 'PATCH',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': categoryTableElement.dataset.csrfToken
                },
                body: JSON.stringify({ categories: ids })
            });

            if (! response.ok) {
                var error = await response.json().catch(function () { return {}; });
                var message = response.status === 401 || response.status === 419
                    ? 'Oturumunuz sona erdi. Sayfayı yenileyip tekrar giriş yapınız.'
                    : error.message || 'Kategori sırası kaydedilemedi. Tekrar deneyiniz.';
                throw new Error(message);
            }

            savedCategoryOrder = ids;
            categoryOrderStatus.className = 'small mb-0 mt-1 text-success';
            categoryOrderStatus.textContent = 'Kategori sırası kaydedildi.';
        } catch (error) {
            setCategoryOrder(savedCategoryOrder);
            categoryOrderStatus.className = 'small mb-0 mt-1 text-danger';
            categoryOrderStatus.textContent = error.message === 'Failed to fetch'
                ? 'Bağlantı kurulamadı. Sıralama kaydedilemedi; tekrar deneyiniz.'
                : error.message;
        } finally {
            setCategoryOrderBusy(false);
        }
    }

    categoryTable.on('row-reordered', function (event, changes) {
        if (changes.length) {
            categoryTable.one('draw', function () {
                saveCategoryOrder();
            });
        }
    });

}
