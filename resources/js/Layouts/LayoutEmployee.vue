<script setup>
import { Link } from '@inertiajs/vue3'
import { Head } from '@inertiajs/vue3'
import { ref } from 'vue';
</script>

<template>
  <div class="app-layout">
    <!-- Sidebar Navigation -->
    <aside class="sidebar">
      <div class="header">
        <span>📱</span> iKONEK176B
      </div>

      <nav class="navbar">
        <Link :href="route('announcement_employee')">📱Post</Link>
        <Link :href="route('document_request_select_employee')">Document</Link>
        <Link :href="route('event_assist_employee')">Event Assistance</Link>
        <Link :href="route('notification_activities_employee')">Notification</Link>
        <Link :href="route('profile_employee')">Profile</Link>
      </nav>
    </aside>

    <!-- Main Content -->
    <div class="main-content">
      <!-- Menu with dots at top-right -->
      <div class="menu-container">
        <div class="dots" @click="toggleMenu">⋮</div>
        <div class="dropdown" v-show="menuVisible">
          <Link :href="route('help_center_employee')">Help Center</Link>
          <br>
          <a href="/employee_term_condition">Terms & Conditions</a><br>
          <Link class="register-btn" :href="route('login')">LOG OUT</Link><br>
        </div>
      </div>

      <main class="container">
        <slot></slot>
      </main>
    </div>
  </div>
</template>

<script>
const menuVisible = ref(false);

function toggleMenu() {
  menuVisible.value = !menuVisible.value;
}

function logout() {
  router.visit(route('login'));
}

function goTo(name) {
  router.visit(route(name));
}
</script>

<style scoped>
.app-layout {
  display: flex;
  height: 100vh;
  overflow: hidden;
}

.sidebar {
  width: 220px;
  background-color: #ffffff;
  display: flex;
  flex-direction: column;
  padding: 1rem;
  border-right: 1px solid #ddd;
}

.header {
  font-weight: bold;
  margin-bottom: 2rem;
}

.navbar {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.main-content {
  flex: 1;
  background-color: #f5f5f5;
  padding: 1rem;
  position: relative;
}

.menu-container {
  position: absolute;
  top: 1rem;
  right: 1rem;
}

.dots {
  cursor: pointer;
  font-size: 1.5rem;
}

.dropdown {
  position: absolute;
  top: 2rem;
  right: 0;
  background: #fff;
  border: 1px solid #ddd;
  border-radius: 6px;
  padding: 0.5rem;
  box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}
</style>
