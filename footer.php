<!-- ══ SCROLL TO TOP ══════════════════════════════════════════════ -->
<button id="scrollTopBtn" title="Volver arriba" aria-label="Volver al inicio de la página">
    <i class="bi bi-arrow-up-short"></i>
</button>

<style>
#scrollTopBtn {
    position: fixed;
    bottom: 2rem;
    right: 2rem;
    z-index: 9999;
    width: 46px;
    height: 46px;
    border-radius: 50%;
    border: none;
    background: #006341;
    color: #fff;
    font-size: 1.4rem;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    box-shadow: 0 4px 14px rgba(0,99,65,.45);
    opacity: 0;
    transform: translateY(16px);
    pointer-events: none;
    transition: opacity .3s ease, transform .3s ease, background .2s ease;
}
#scrollTopBtn.visible {
    opacity: 1;
    transform: translateY(0);
    pointer-events: auto;
}
#scrollTopBtn:hover {
    background: #004d33;
    transform: translateY(-3px);
    box-shadow: 0 6px 18px rgba(0,99,65,.55);
}
#scrollTopBtn:active { transform: scale(.95); }
</style>

<script>
(function () {
    const btn = document.getElementById('scrollTopBtn');
    if (!btn) return;

    // Mostrar tras bajar 300 px
    window.addEventListener('scroll', function () {
        if (window.scrollY > 300) {
            btn.classList.add('visible');
        } else {
            btn.classList.remove('visible');
        }
    }, { passive: true });

    // Scroll suave al tope
    btn.addEventListener('click', function () {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });
})();
</script>

<!-- Footer -->
<footer class="text-center text-lg-start text-white" style="background-color:#006341">
    <div class="container p-4 pb-0">
        <section>
            <div class="row">
                <!-- Descripción -->
                <div class="col-md-3 col-lg-3 col-xl-3 mx-auto mt-3">
                    <h6 class="text-uppercase mb-4 fw-bold">TECNOAPPS</h6>
                    <p>Somos especialistas en el desarrollo de aplicaciones móviles y soluciones tecnológicas innovadoras para impulsar tu negocio en la era digital.</p>
                </div>

                <hr class="w-100 clearfix d-md-none">

                <!-- Productos -->
                <div class="col-md-2 col-lg-2 col-xl-2 mx-auto mt-3">
                    <h6 class="text-uppercase mb-4 fw-bold">PRODUCTOS</h6>
                    <p><a class="text-white text-decoration-none" href="#">Aplicaciones móviles</a></p>
                    <p><a class="text-white text-decoration-none" href="#">Desarrollo Web</a></p>
                    <p><a class="text-white text-decoration-none" href="#">Software comercial</a></p>
                    <p><a class="text-white text-decoration-none" href="#">Inteligencia artificial</a></p>
                </div>

                <hr class="w-100 clearfix d-md-none">

                <!-- Contacto -->
                <div class="col-md-4 col-lg-3 col-xl-3 mx-auto mt-3">
                    <h6 class="text-uppercase mb-4 fw-bold">Contacto</h6>
                    <p><i class="bi bi-geo-alt-fill me-2"></i>Girardot, Cundinamarca, CO</p>
                    <p><i class="bi bi-envelope-fill me-2"></i>sprite3d1893@gmail.com</p>
                    <p><i class="bi bi-phone-fill me-2"></i>+57 314 312 4294</p>
                    <p><i class="bi bi-printer-fill me-2"></i>+57 311 519 4662</p>
                </div>

                <!-- Redes sociales -->
                <div class="col-md-3 col-lg-2 col-xl-2 mx-auto mt-3">
                    <h6 class="text-uppercase mb-4 fw-bold">REDES SOCIALES</h6>
                    <a class="btn btn-primary btn-floating m-1" style="background-color:#3b5998" href="#" role="button"><i class="bi bi-facebook"></i></a>
                    <a class="btn btn-primary btn-floating m-1" style="background-color:#55acee" href="#" role="button"><i class="bi bi-twitter-x"></i></a>
                    <a class="btn btn-primary btn-floating m-1" style="background-color:#dd4b39" href="#" role="button"><i class="bi bi-google"></i></a>
                    <a class="btn btn-primary btn-floating m-1" style="background-color:#ac2bac" href="#" role="button"><i class="bi bi-instagram"></i></a>
                    <a class="btn btn-primary btn-floating m-1" style="background-color:#0082ca" href="#" role="button"><i class="bi bi-linkedin"></i></a>
                    <a class="btn btn-primary btn-floating m-1" style="background-color:#333333" href="#" role="button"><i class="bi bi-github"></i></a>
                </div>
            </div>
        </section>
    </div>

    <!-- Copyright -->
    <div class="text-center p-3" style="background-color:rgba(0,0,0,0.2)">
        © <?php echo date('Y'); ?> — Sistema RSNNA | Desarrollado por <strong>TECNOAPPS</strong>
    </div>
</footer>