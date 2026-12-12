<template>
  <header><nav>
    <strong><svg width="32" height="32" viewBox="0 0 32 32" aria-hidden="true"><rect width="32" height="32" rx="9" fill="#14675c"/><path d="M4 17h7l4-9 4 16 3-7h6" stroke="white" fill="none" stroke-width="2"/></svg>Пульс</strong>
    <RouterLink to="/">Обзор</RouterLink>
    <RouterLink to="/sites">Сайты</RouterLink>
  </nav></header>
  <main><RouterView /></main>
</template>
