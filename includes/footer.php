            </div><!-- .content-area -->
        </main>
    </div><!-- .app-layout -->
    
    <script src="/site/assets/js/app.js"></script>
    <?php if (isset($extraScripts)): ?>
        <?php foreach ($extraScripts as $script): ?>
            <script src="<?= $script ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>
