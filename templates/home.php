<?php

declare(strict_types=1);
?>
<section class="home">
    <h1 class="home__heading"><?= e(t('home.heading')) ?></h1>
    <p class="home__text"><?= e(t('home.text')) ?></p>

    <nav class="home__links">
        <a class="home__row" href="/registration">
            <span class="home__num">01</span>
            <span class="home__label"><?= e(t('home.cta_register')) ?></span>
            <span class="home__arrow">&rarr;</span>
        </a>
        <a class="home__row" href="/login">
            <span class="home__num">02</span>
            <span class="home__label"><?= e(t('home.cta_login')) ?></span>
            <span class="home__arrow">&rarr;</span>
        </a>
        <a class="home__row" href="/profile">
            <span class="home__num">03</span>
            <span class="home__label"><?= e(t('home.cta_profile')) ?></span>
            <span class="home__arrow">&rarr;</span>
        </a>
    </nav>
</section>
