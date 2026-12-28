      </div>
    </section>
  </div>

  <?php include __DIR__ . '/footer.php'; ?>

  <aside class="control-sidebar control-sidebar-dark"></aside>
</div>

<?php include __DIR__ . '/javascript.php'; ?>
<script>
  // กันกดปุ่มซ้ำ: ส่งฟอร์มแล้วปิดปุ่มทันที (ฝั่งเซิร์ฟเวอร์ก็กันซ้ำอีกชั้นหนึ่ง)
  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (e.defaultPrevented) return;
    setTimeout(function () {
      f.querySelectorAll('button[type=submit]').forEach(function (b) { b.disabled = true; });
      if (f.id) document.querySelectorAll('button[form="' + f.id + '"]').forEach(function (b) { b.disabled = true; });
    }, 0);
  });
  window.addEventListener('pageshow', function (e) { if (e.persisted) location.reload(); });
  $(function () { $('[data-toggle="tooltip"]').tooltip(); });
</script>
<?php if (!empty($extraJs)) { echo $extraJs; } ?>
</body>
</html>
