/**
 * Readscope Booking: photo lightbox of tour, hotel and room pages
 * Loaded only on pages that show it (see app/Support/FrontendAssets.php); needs frontend-booking.js first.
 */

(function () {
    const api = window.readscopeFrontend;
    if (!api || api.loaded.lightbox) {
        return;
    }
    api.loaded.lightbox = true;

    /* =======================================================
       STEP 4: ZERO-DEPENDENCY PHOTO LIGHTBOX & GALLERY
       ======================================================= */
    function initLightbox() {
        const galleryImages = Array.from(document.querySelectorAll(
            '.readscope-hero-img img, .readscope-featured-banner img, .readscope-gallery-item img, .readscope-gallery-grid img, .readscope-room-card-img img'
        ));

        if (galleryImages.length === 0) return;

        let currentIndex = 0;
        let activeImagesList = [];

        let overlay = document.getElementById('readscope-lightbox-overlay');
        if (!overlay) {
            overlay = document.createElement('div');
            overlay.id = 'readscope-lightbox-overlay';
            overlay.className = 'readscope-lightbox-overlay';
            const label = (key, fallback) => {
                const holder = document.createElement('i');
                holder.textContent = window.readscopeFrontend.text(key, fallback);
                return holder.innerHTML.replace(/"/g, '&quot;');
            };
            overlay.innerHTML = `
                <div class="readscope-lightbox-container">
                    <button type="button" class="readscope-lightbox-close" aria-label="${label('close', 'Close')}">&times;</button>
                    <button type="button" class="readscope-lightbox-prev" aria-label="${label('previous', 'Previous')}">&#8249;</button>
                    <img class="readscope-lightbox-img" src="" alt="">
                    <div class="readscope-lightbox-caption"></div>
                    <button type="button" class="readscope-lightbox-next" aria-label="${label('next', 'Next')}">&#8250;</button>
                </div>
            `;
            document.body.appendChild(overlay);
        }

        const imgEl = overlay.querySelector('.readscope-lightbox-img');
        const captionEl = overlay.querySelector('.readscope-lightbox-caption');
        const closeBtn = overlay.querySelector('.readscope-lightbox-close');
        const prevBtn = overlay.querySelector('.readscope-lightbox-prev');
        const nextBtn = overlay.querySelector('.readscope-lightbox-next');

        function showImage(index) {
            if (index < 0) index = activeImagesList.length - 1;
            if (index >= activeImagesList.length) index = 0;
            currentIndex = index;

            const target = activeImagesList[currentIndex];
            const src = target.getAttribute('data-full-src') || target.currentSrc || target.src;
            const caption = target.getAttribute('alt') || target.getAttribute('title') || '';

            imgEl.src = src;
            imgEl.alt = caption;
            captionEl.textContent = caption;

            prevBtn.style.display = activeImagesList.length > 1 ? 'flex' : 'none';
            nextBtn.style.display = activeImagesList.length > 1 ? 'flex' : 'none';
        }

        function openLightbox(list, index) {
            activeImagesList = list;
            showImage(index);
            overlay.classList.add('is-active');
            document.body.style.overflow = 'hidden';
        }

        function closeLightbox() {
            overlay.classList.remove('is-active');
            document.body.style.overflow = '';
            imgEl.src = '';
        }

        galleryImages.forEach((img) => {
            img.style.cursor = 'zoom-in';
            img.addEventListener('click', function (e) {
                e.preventDefault();
                const parentSection = img.closest('.readscope-container') || document;
                const sectionImgs = Array.from(parentSection.querySelectorAll(
                    '.readscope-hero-img img, .readscope-featured-banner img, .readscope-gallery-item img, .readscope-gallery-grid img, .readscope-room-card-img img'
                ));
                const list = sectionImgs.length > 0 ? sectionImgs : galleryImages;
                const idx = list.indexOf(img);
                openLightbox(list, idx >= 0 ? idx : 0);
            });
        });

        closeBtn.addEventListener('click', closeLightbox);
        overlay.addEventListener('click', function (e) {
            if (e.target === overlay) {
                closeLightbox();
            }
        });

        prevBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            showImage(currentIndex - 1);
        });

        nextBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            showImage(currentIndex + 1);
        });

        document.addEventListener('keydown', function (e) {
            if (!overlay.classList.contains('is-active')) return;
            if (e.key === 'Escape') {
                closeLightbox();
            } else if (e.key === 'ArrowLeft') {
                showImage(currentIndex - 1);
            } else if (e.key === 'ArrowRight') {
                showImage(currentIndex + 1);
            }
        });
    }

    function init() {
        initLightbox();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
