<nav class="session-nav">
  <span><?= e($_SESSION['login_id'] ?? '') ?>でログイン中</span>
  <form method="post" action="/logout">
    <button type="submit">ログアウト</button>
  </form>
</nav>
