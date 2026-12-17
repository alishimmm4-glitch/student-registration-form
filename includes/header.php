<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($pageTitle ?? 'Campus Portal') ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Sora:wght@500;700;800&family=Figtree:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <div class="bg" aria-hidden="true">
    <span class="orb o1"></span><span class="orb o2"></span><span class="orb o3"></span>
  </div>

  <header class="site-header" id="siteHeader">
    <div class="bar">
      <a class="brand" href="#top"><span class="logo">C</span> Campus Portal</a>

      <nav class="menu" id="menu" aria-label="Main menu">
        <a href="#top">Home</a>
        <a href="#departments">Departments</a>
        <a href="#contact">Contact</a>
        <a class="cta" href="#register">Register</a>
      </nav>

      <button class="burger" id="burger" aria-label="Open menu" aria-expanded="false" aria-controls="menu">
        <span></span><span></span><span></span>
      </button>
    </div>
  </header>