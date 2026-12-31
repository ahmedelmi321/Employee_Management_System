      <footer class="dashboard-footer">© <?= date('Y') ?> EMS. All rights reserved.</footer>
    </div>
  </section>
</div>

<script>
// Open and close the sidebar on small screens
document.querySelector('.menu-toggle')?.addEventListener('click', () => document.querySelector('.dashboard-sidebar')?.classList.toggle('sidebar-open'));

// Automatic session expiry: reload after the timeout, the server then shows the "session expired" message
setTimeout(() => window.location.replace(window.location.href), <?= (SESSION_TIMEOUT + 2) * 1000 ?>);
</script>
