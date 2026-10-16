<?php
$bodyClass = 'page-homepage-courses';
require_once 'config.php';
date_default_timezone_set('Asia/Kolkata');

// Default fallback slide (Original ANRF-PAIR Group Photo)
$defaultSlide = [
    [
        'src' => 'assets/img/1.jpg',
        'alt' => 'ANRF PAIR Group Photo',
        'caption' => ''
    ]
];

$sliderImages = [];
$nowStr = date('Y-m-d H:i:s');

try {
    $reqPrefix = isset($_GET['prefix']) ? strtolower(trim($_GET['prefix'])) : null;
    $validPrefixes = ['cuk', 'kannur', 'mgu', 'ou', 'svu', 'uoh', 'yvu'];

    if ($reqPrefix && in_array($reqPrefix, $validPrefixes, true)) {
        $stmt = $pdo->prepare("
            SELECT * FROM `homepage_banners`
            WHERE status = 'Active'
              AND (institute_prefix = :prefix OR institute_prefix = 'all' OR institute_prefix = '' OR institute_prefix IS NULL)
              AND (start_datetime IS NULL OR start_datetime <= :now1)
              AND (end_datetime IS NULL OR end_datetime >= :now2)
            ORDER BY display_order ASC, start_datetime DESC, id DESC
        ");
        $stmt->execute([':prefix' => $reqPrefix, ':now1' => $nowStr, ':now2' => $nowStr]);
    } else {
        $stmt = $pdo->prepare("
            SELECT * FROM `homepage_banners`
            WHERE status = 'Active'
              AND (start_datetime IS NULL OR start_datetime <= :now1)
              AND (end_datetime IS NULL OR end_datetime >= :now2)
            ORDER BY display_order ASC, start_datetime DESC, id DESC
        ");
        $stmt->execute([':now1' => $nowStr, ':now2' => $nowStr]);
    }
    $banners = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!empty($banners)) {
        $activeSlides = [];
        foreach ($banners as $b) {
            $titleText = !empty($b['title']) ? $b['title'] : (!empty($b['caption']) ? $b['caption'] : 'ANRF PAIR Event Poster');
            $activeSlides[] = [
                'src' => $b['image_path'],
                'alt' => !empty($b['title']) ? $b['title'] : 'ANRF PAIR Event Poster',
                'caption' => '',
                'is_poster' => true
            ];
        }
        $sliderImages = array_merge($activeSlides, $defaultSlide);
    } else {
        $sliderImages = $defaultSlide;
    }
} catch (PDOException $e) {
    $sliderImages = $defaultSlide;
}
?>

<?php include 'header.php'; ?>

<?php if (!empty($sliderImages)): ?>
<!-- MAIN HOME SLIDER (HORIZONTAL SLIDING CAROUSEL) -->
<section id="homepage-slider">
    <div class="main-slider">
        <div class="slider-track" id="slider-track">
            <?php foreach ($sliderImages as $idx => $slide): ?>
                <div class="slide <?= $idx === 0 ? 'active' : '' ?>">
                    <img src="<?= htmlspecialchars($slide['src']) ?>"
                         data-at2x="<?= htmlspecialchars($slide['src']) ?>"
                         alt="<?= htmlspecialchars($slide['alt']) ?>"
                         <?= $idx === 0 ? 'loading="eager" fetchpriority="high"' : 'loading="lazy"' ?>
                         decoding="async">

                    <?php if (!empty($slide['caption'])): ?>
                        <div class="slide-overlay">
                            <h2><?= htmlspecialchars($slide['caption']) ?></h2>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if (count($sliderImages) > 1): ?>
            <!-- Slide Indicators/Dots -->
            <div class="slider-indicators">
                <?php foreach ($sliderImages as $idx => $slide): ?>
                    <span class="indicator <?= $idx === 0 ? 'active' : '' ?>" data-slide-to="<?= $idx ?>"></span>
                <?php endforeach; ?>
            </div>

            <button class="slider-btn prev" aria-label="Previous Slide">&#10094;</button>
            <button class="slider-btn next" aria-label="Next Slide">&#10095;</button>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>

<?php include 'whatsnew.php'; ?>

<?php include 'logoscroll.php'; ?>

<?php include 'about-1.php'; ?>

<?php include 'stats.php'; ?>

<!-- ======= END CALENDAR ======= -->

<?php include 'gallery-1.php'; ?>

<?php include 'footer.php'; ?>

<!-- HORIZONTAL SLIDER SCRIPT -->
<script>
    const sliderTrack = document.getElementById("slider-track");
    const slides = document.querySelectorAll(".slide");
    const indicators = document.querySelectorAll(".indicator");
    const next = document.querySelector(".next");
    const prev = document.querySelector(".prev");
    const sliderContainer = document.querySelector(".main-slider");
    let index = 0;
    let autoplayTimer = null;
    const intervalTime = 5000; // 5 seconds

    function showSlide(i) {
        if (!slides || slides.length === 0) return;
        index = (i + slides.length) % slides.length;

        if (sliderTrack) {
            sliderTrack.style.transform = `translateX(-${index * 100}%)`;
        }

        slides.forEach((slide, idx) => {
            if (idx === index) {
                slide.classList.add("active");
            } else {
                slide.classList.remove("active");
            }
        });

        indicators.forEach((ind, idx) => {
            if (idx === index) {
                ind.classList.add("active");
            } else {
                ind.classList.remove("active");
            }
        });
    }

    function nextSlide() {
        if (slides.length <= 1) return;
        showSlide(index + 1);
    }

    function prevSlide() {
        if (slides.length <= 1) return;
        showSlide(index - 1);
    }

    function startAutoplay() {
        if (slides.length <= 1) return;
        if (autoplayTimer) clearInterval(autoplayTimer);
        autoplayTimer = setInterval(nextSlide, intervalTime);
    }

    function stopAutoplay() {
        if (autoplayTimer) {
            clearInterval(autoplayTimer);
            autoplayTimer = null;
        }
    }

    if (next) {
        next.addEventListener("click", () => {
            nextSlide();
            startAutoplay(); // Reset timer on manual click
        });
    }
    if (prev) {
        prev.addEventListener("click", () => {
            prevSlide();
            startAutoplay(); // Reset timer on manual click
        });
    }

    if (indicators.length > 0) {
        indicators.forEach((indicator) => {
            indicator.addEventListener("click", (e) => {
                const slideTo = parseInt(e.target.getAttribute("data-slide-to"));
                showSlide(slideTo);
                startAutoplay(); // Reset timer on indicator click
            });
        });
    }

    // Touch / Swipe support
    let touchStartX = 0;
    let touchEndX = 0;
    if (sliderContainer) {
        sliderContainer.addEventListener("touchstart", (e) => {
            touchStartX = e.changedTouches[0].screenX;
            stopAutoplay();
        }, { passive: true });

        sliderContainer.addEventListener("touchend", (e) => {
            touchEndX = e.changedTouches[0].screenX;
            if (touchStartX - touchEndX > 50) {
                nextSlide();
            } else if (touchEndX - touchStartX > 50) {
                prevSlide();
            }
            startAutoplay();
        }, { passive: true });

        // Pause autoplay on hover to allow reading content
        if (slides.length > 1) {
            sliderContainer.addEventListener("mouseenter", stopAutoplay);
            sliderContainer.addEventListener("mouseleave", startAutoplay);
        }
    }

    // Callback triggered by preloader when loading is finished
    window.startSliderAutoplay = function() {
        if (slides.length > 1) {
            startAutoplay();
        }
    };

    // Fail-safe: if preloader is not present, start autoplay immediately
    document.addEventListener("DOMContentLoaded", () => {
        if (!document.getElementById("preloader")) {
            if (slides.length > 1) {
                startAutoplay();
            }
        }
    });
</script>
</body>
