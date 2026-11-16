document.querySelectorAll('#menu-navigation a').forEach(function (link) {
    link.addEventListener('click', function (event) {
        var navigation = document.getElementById('menu-navigation');

        if (navigation.classList.contains('show')) {
            event.preventDefault();

            navigation.addEventListener('hidden.bs.collapse', function () {
                var target = document.getElementById(link.hash.slice(1));

                if (target) {
                    window.history.replaceState(null, '', link.hash);
                    target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            }, { once: true });

            bootstrap.Collapse.getOrCreateInstance(navigation).hide();
        }
    });
});

var productDetail = document.getElementById('product-detail');

if (productDetail) {
    productDetail.addEventListener('show.bs.modal', function (event) {
        var trigger = event.relatedTarget;

        if (! trigger) {
            event.preventDefault();
            return;
        }

        var product = trigger.dataset;
        var image = document.getElementById('product-detail-image');
        var description = document.getElementById('product-detail-description');
        var status = document.getElementById('product-detail-status');
        var available = product.productAvailable === '1';

        document.getElementById('product-detail-title').textContent = product.productName;
        document.getElementById('product-detail-category').textContent = product.productCategory;
        document.getElementById('product-detail-price').textContent = product.productPrice;

        image.src = product.productImage;
        image.alt = product.productName;
        image.hidden = false;

        description.textContent = product.productDescription || '';
        description.hidden = ! product.productDescription;

        if (product.productDescription) {
            productDetail.setAttribute('aria-describedby', 'product-detail-description');
        } else {
            productDetail.removeAttribute('aria-describedby');
        }

        status.textContent = available ? 'Stokta Var' : 'Tükendi';
        status.className = available ? 'badge text-bg-success' : 'badge text-bg-secondary';
    });

    productDetail.addEventListener('hidden.bs.modal', function () {
        var image = document.getElementById('product-detail-image');
        image.hidden = true;
        image.removeAttribute('src');
    });
}
