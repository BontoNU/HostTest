<template>
    <Head>
        <title>System Admin Dashboard</title>
    </Head>

    <!-- Full Screen Layout -->
    <div class="app-container">
        <!-- Orange Header with Logo and Settings -->
        <div class="header-bar">
            <div class="header-content">
                <div class="logo-section">
                    <img src="/assets/ADMIN LOGO1.png" alt="Logo" class="header-logo" />
                </div>
                <div class="header-actions">
                    <img src="/assets/SETTINGS.png" alt="Settings" class="settings-btn-img" @click="toggleSettings" />
                    <!-- Settings Dropdown -->
                    <div v-if="showSettings" class="settings-dropdown">
                        <Link href="#" class="settings-item" @click="closeSettings">Terms & Conditions</Link>
                        <Link href="#" class="settings-item" @click.prevent="logout">
                            Sign Out
                        </Link>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Content Area - Full Width -->
        <div class="main-layout">
            <!-- Profile Card and Navigation Sidebar -->
            <div class="sidebar">
                <div class="profile-card">
                    <img src="/assets/ADMIN.png" alt="Profile" class="profile-avatar" />
                    <div class="profile-info">
                        <div class="profile-name">{{user.name || 'Unknown User'}}</div>
                        <div class="profile-role">{{ displayRole }}</div>
                    </div>
                </div>

                <div class="nav-menu">
                    <Link 
                        :href="route('dashboard_admin')" 
                        class="nav-item active"
                    >
                        📊 Dashboard
                    </Link>
                    <Link 
                        :href="route('history_admin')" 
                        class="nav-item"
                    >
                        📜 History
                    </Link>
                    <Link 
                        :href="route('register_request_admin')" 
                        class="nav-item"
                    >
                        📝 Register Request
                    </Link>
                                        <Link 
                        :href="route('registration_employee')" 
                        class="nav-item"
                    >
                        📝 Register Official
                    </Link>
                    <Link 
                        :href="route('report_admin')" 
                        class="nav-item"
                    >
                        🚩 Report
                    </Link>
                </div>

            </div>

            <!-- Content Area -->
            <div class="content-area">
                <!-- Main Content Panel -->
                <div class="main-content">
                    <!-- Dashboard Header -->
                    <div class="dashboard-header">
                        <div class="dashboard-title">
                            <h2>Dashboard and User Management</h2>
                        </div>
                        <div class="header-icon">
                            <img src="/assets/ICON.png" alt="iKONEK" class="small-logo" />
                        </div>
                    </div>

                    <!-- Dashboard Content -->
                    <div class="dashboard-container">
                        <!-- Top Metrics Grid -->
                        <div class="metrics-grid">
                            <!-- Total Registration Requests Card -->
                            <div class="metric-card">
                                <div class="metric-header">
                                    <div class="metric-info">
                                        <div class="metric-icon">📨</div>
                                        <div class="metric-title">Registration Requests</div>
                                    <div class="metric-subtitle">As of {{ currentDate }}</div>                                    </div>
                                    <div class="metric-value green">12</div>
                                </div>
                                
                            </div>
                            <div class="metric-card">
                               <div class="metric-header">
                                    <div class="metric-info">
                                        <div class="metric-icon">✔️</div>
                                        <div class="metric-title">Services Approved</div>
                                    <div class="metric-subtitle">As of {{ currentDate }}</div>                                    </div>
                                    <div class="metric-value green">240</div>
                                </div>
                            </div>
                            <div class="metric-card">
                                <div class="metric-header">
                                    <div class="metric-info">
                                        <div class="metric-icon">📣</div>
                                        <div class="metric-title">Total Posts</div>
                                    <div class="metric-subtitle">As of {{ currentDate }}</div>                                    </div>
                                    <div class="metric-value green">500</div>
                                </div>
                            </div>
                            <div class="metric-card">
                                <div class="metric-header">
                                    <div class="metric-info">
                                        <div class="metric-icon">👫</div>
                                        <div class="metric-title">Total Residents</div>
                                    <div class="metric-subtitle">As of {{ currentDate }}</div>                                    </div>
                                    <div class="metric-value green">989</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ================= USER MANAGEMENT SECTION ================= -->
                    <div class="user-management-section">
                        <!-- Filter Header -->
                        <div class="ums-filter-bar">
                            <div class="filter-left">
                                <span class="filter-label">Filter by</span>
                                <select class="filter-dropdown" v-model="sortBy">
                                    <option value="newest">NEWEST</option>
                                    <option value="oldest">OLDEST</option>
                                </select>
                                <select class="filter-dropdown" v-model="roleFilter">
                                    <option value="all">ALL</option>
                                    <option value="resident">RESIDENT</option>
                                    <option value="official">OFFICIAL</option>
                                </select>
                            </div>
                            <div class="filter-right">
                                <input type="text" class="filter-search" placeholder="SEARCH..." v-model="searchQuery" />
                                <button class="search-icon-btn">🔍</button>
                            </div>
                        </div>

                        <!-- Users Table -->
                        <div class="ums-table-wrapper">
                            <table class="ums-table">
                                <thead>
                                    <tr>
                                        <th>PROFILE</th>
                                        <th>FULL NAME</th>
                                        <th>ADDRESS</th>
                                        <th>CONTACT NUMBER</th>
                                        <th>ROLE</th>
                                        <th>POSTS</th>
                                        <th>COMMENTS</th>
                                        <th>DATE JOINED</th>
                                        <th>ACTIONS</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="user in filteredUsers" :key="user.id">
                                        <td>
                                            <img :src="user.profile" class="ums-avatar" alt="Profile" />
                                        </td>
                                        <td>{{ user.name }}</td>
                                        <td>{{ user.address }}</td>
                                        <td>{{ user.contact }}</td>
                                        <td>
                                            <span :class="['role-badge', user.role === 'Official' ? 'role-official' : 'role-resident']">
                                                {{ user.role.toUpperCase() }}
                                            </span>
                                        </td>
                                        <td>{{ user.posts }}</td>
                                        <td>{{ user.comments }}</td>
                                        <td>{{ user.joined }}</td>
                                        <td>
                                            <div class="action-buttons">
                                                <button class="btn-action btn-restrict" @click="restrictUser(user.id)">
                                                    🔒 Restrict
                                                </button>
                                                <button class="btn-action btn-password" @click="changePassword(user.id)">
                                                    🔑 Password
                                                </button>
                                                <button class="btn-action btn-delete" @click="deleteUser(user.id)">
                                                    🗑️ Delete
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <!-- =========================================================== -->
                    
                </div>
            </div>
            
        </div>
        
    </div>
    
</template>

<script setup>
import { Link } from '@inertiajs/vue3'
import { Head, usePage } from '@inertiajs/vue3'
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { router } from '@inertiajs/vue3'

  // --- Inertia-shared auth user ---
const page = usePage()
const user = computed(() => page?.props?.value?.auth?.user ?? page?.props?.auth?.user ?? null)

// map of role_id -> role_name (based on the table you provided)
const roleMap = {
  1: 'Resident',
  2: 'Barangay Captain',
  3: 'Barangay Secretary',
  4: 'Barangay Treasurer',
  5: 'Barangay Kagawad',
  6: 'Sangguniang Kabataan Chairman',
  7: 'Sangguniang Kabataan Kagawad',
  9: 'System Admin',
}

// computed display role (safe if user is null)
const displayRole = computed(() => {
  const id = user.value?.fk_role_id ?? user.value?.role_id ?? null
  return id ? (roleMap[id] ?? `Role ${id}`) : 'Resident' // fallback to 'Resident' or whatever you prefer
})

// Reactive data
const showSettings = ref(false)
const postRequestYear = ref('2025')
const postRequestRange = ref('jan')
const reportYear = ref('2025')
const reportRange = ref('jan')
const comparisonYear = ref('2025')
const comparisonRange = ref('jan')

// Computed properties
const currentDate = computed(() => {
    const date = new Date()
    return date.toLocaleDateString('en-US', { 
        month: '2-digit', 
        day: '2-digit', 
        year: 'numeric' 
    })
})

// Methods
const toggleSettings = () => {
    showSettings.value = !showSettings.value
}

const closeSettings = () => {
    showSettings.value = false
}

const logout = () => {
  router.get(route('login_admin'))
}

const openHelp = () => {
    console.log('Open help center')
}

// Close dropdowns when clicking outside
const handleClickOutside = (event) => {
    if (!event.target.closest('.header-actions')) {
        showSettings.value = false
    }
}

onMounted(() => {
    document.addEventListener('click', handleClickOutside)
})

onUnmounted(() => {
    document.removeEventListener('click', handleClickOutside)
})

// ================= USER MANAGEMENT LOGIC =================

// sample users (replace with backend data later)
const users = ref([
  {
    id: 1,
    profile: '/assets/ADMIN.png',
    name: 'John Rey Santiago',
    address: 'Phase 2 Package 3 Block 27 Lot 23 Kanlaon St.',
    contact: '09227893121',
    role: 'Resident',
    posts: 5,
    comments: 15,
    joined: '05/31/2025'
  },
  {
    id: 2,
    profile: '/assets/ADMIN.png',
    name: 'Joshua Rodriguez',
    address: 'Phase 2 Package 2 Block 2 Lot 1 Ayas St.',
    contact: '09102345125',
    role: 'Resident',
    posts: 1,
    comments: 5,
    joined: '04/01/2025'
  },
  {
    id: 3,
    profile: '/assets/ADMIN.png',
    name: 'Maria Santos',
    address: 'Phase 3 Package 4 Block 10 Lot 5',
    contact: '09187654321',
    role: 'Resident',
    posts: 8,
    comments: 23,
    joined: '03/20/2025'
  },
  {
    id: 4,
    profile: '/assets/ADMIN.png',
    name: 'Kap. Sammy DG Reyes',
    address: 'Phase 1 Package 1 Block 5 Lot 12',
    contact: '09123456789',
    role: 'Official',
    posts: 12,
    comments: 45,
    joined: '01/15/2025'
  }
])

// Filters
const searchQuery = ref('')
const sortBy = ref('newest')
const roleFilter = ref('all')

// Computed Filtered Users
const filteredUsers = computed(() => {
    let list = [...users.value]

    // Search
    if (searchQuery.value) {
        list = list.filter(u =>
            u.name.toLowerCase().includes(searchQuery.value.toLowerCase())
        )
    }

    // Role Filter
    if (roleFilter.value !== 'all') {
        list = list.filter(u => u.role.toLowerCase() === roleFilter.value)
    }

    // Sorting
    if (sortBy.value === 'oldest') {
        list.reverse()
    }

    return list
})

// Actions
const restrictUser = (id) => {
    alert(`User ${id} restricted.`)
}

const changePassword = (id) => {
    alert(`Password updated for user ${id}.`)
}

const deleteUser = (id) => {
    if (confirm("Are you sure you want to delete this user?")) {
        users.value = users.value.filter(u => u.id !== id)
        alert("User deleted.")
    }
}

</script>

<style scoped>
/* Full screen layout reset */
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

.app-container {
    min-height: 100vh;
    width: 100vw;
    background: url('/assets/BG MAIN.png') no-repeat center center fixed;
    background-size: cover;
    background-attachment: fixed;
    display: flex;
    flex-direction: column;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
}

/* Orange Header Bar */
.header-bar {
    background: linear-gradient(135deg, #2e2e2e, #2e2e2e);
    color: white;
    padding: 5px 0;
    box-shadow: 0 4px 15px rgba(255, 140, 66, 0.3);
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    width: 100%;
    z-index: 1000;
}

.header-content {
    max-width: none;
    width: 100%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0 10px;
}

.logo-section {
    display: flex;
    align-items: center;
    gap: 12px;
}

.header-logo {
    width: 180px;
    height: 60px;
    padding: 1px;
}

.header-actions {
    position: relative;
}

.settings-btn-img {
    margin-right: 30px;
    width: 30px;
    cursor: pointer;
    transition: transform 0.2s;
}

.settings-btn-img:hover {
    transform: scale(1.1);
}

.settings-dropdown {
    position: absolute;
    top: 100%;
    right: 0;
    background: white;
    border-radius: 12px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
    min-width: 200px;
    z-index: 1000;
    margin-top: 10px;
    border: 1px solid rgba(0,0,0,0.1);
    overflow: hidden;
}

.settings-item {
    display: block;
    padding: 15px 20px;
    text-decoration: none;
    color: #333;
    border-bottom: 1px solid #f0f0f0;
    transition: all 0.2s;
    cursor: pointer;
    font-weight: 500;
}

.settings-item:hover {
    background: #fff7ef;
    color: #ff8c42;
}

.settings-item:last-child {
    border-bottom: none;
}

/* Main Layout - Full Width */
.main-layout {
    flex: 1;
    display: grid;
    grid-template-columns: 300px 1fr;
    gap: 25px;
    width: 100%;
    max-width: none;
    margin: 0;
    margin-top: 70px;
    padding: 25px 30px;
}

/* Sidebar */
.sidebar {
    background: transparent;
    padding-right: 20px;
}

.profile-card {
    background: linear-gradient(135deg, #2e2e2e, #2e2e2e);
    border-radius: 15px;
    padding: 20px;
    color: white;
    display: flex;
    align-items: center;
    gap: 15px;
    margin-bottom: 20px;
    box-shadow: 0 8px 25px rgba(35, 150, 64, 0.3);
    border: 1px solid rgba(255,255,255,0.2);
}



.profile-avatar {
    width: 55px;
    height: 55px;
    border-radius: 12px;
    object-fit: cover;
    box-shadow: 0 4px 12px rgba(0,0,0,0.2);
}

.profile-name {
    font-weight: 700;
    font-size: 17px;
    text-shadow: 0 1px 3px rgba(0,0,0,0.2);
}

.profile-role {
    font-size: 12px;
    background: #ff8c42;
    padding: 4px 12px;
    border-radius: 15px;
    display: inline-block;
    font-weight: 600;
    backdrop-filter: blur(10px);
    margin-top: 5px;
}

.nav-menu {
    background: white;
    border-radius: 15px;
    overflow: hidden;
    box-shadow: 0 8px 25px rgba(0,0,0,0.08);
    margin-bottom: 20px;
    border: 1px solid rgba(0,0,0,0.05);
}

.nav-item {
    display: block;
    padding: 15px 20px;
    text-decoration: none;
    color: #333;
    border-bottom: 1px solid #f8f9fa;
    transition: all 0.3s ease;
    cursor: pointer;
    font-weight: 500;
}

.nav-item:last-child {
    border-bottom: none;
}

.nav-item:hover {
    background: #fff7ef;
    transform: translateX(3px);
}

.nav-item.active {
    background: linear-gradient(135deg, #fff7ef, #ffede0);
    color: #239640;
    font-weight: 600;
    border-left: 4px solid #239640;
}

.faq-btn {
    width: 100%;
    background: linear-gradient(135deg, #2bb24a, #239640);
    color: white;
    border: none;
    padding: 15px 20px;
    border-radius: 12px;
    font-weight: 600;
    cursor: pointer;
    box-shadow: 0 6px 20px rgba(43, 178, 74, 0.3);
    transition: all 0.3s ease;
    font-size: 14px;
}

.faq-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(43, 178, 74, 0.4);
}

/* Content Area */
.content-area {
    display: flex;
    flex-direction: column;
    width: 100%;
}

/* Main Content */
.main-content {
    background: white;
    border-radius: 15px;
    overflow: hidden;
    box-shadow: 0 8px 25px rgba(0,0,0,0.08);
    flex: 1;
    border: 1px solid rgba(0,0,0,0.05);
}
.metric-icon {
   padding-bottom: 5px;
    font-size: 35px;
}

.dashboard-header {
    background: #ff8c42;
    color: white;
    padding: 15px 25px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.dashboard-title h2 {
    font-size: 22px;
    font-weight: 700;
    margin: 0;
    text-shadow: 0 1px 3px rgba(0,0,0,0.2);
}

.small-logo {
    width: 28px;
    height: 28px;
    border-radius: 6px;
    padding: 3px;
}

/* Dashboard Container */
.dashboard-container {
    padding: 25px;
}

/* Metrics Grid */
.metrics-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 25px;
    margin-bottom: 30px;
}

.metric-card {
    background: white;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 6px 18px rgba(0,0,0,0.04);
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.metric-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.metric-info {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.metric-title {
    font-weight: 700;
    font-size: 16px;
    color: #333;
}

.metric-subtitle {
    font-size: 12px;
    color: #8b8b8b;
}

.metric-value {
    font-size: 36px;
    font-weight: 900;
    padding: 10px 20px;
    border-radius: 10px;
    min-width: 88px;
    text-align: center;
    color: white;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.metric-value.green {
    background: linear-gradient(135deg, #373737, #373737);
    color: #ffffff;
}

.metric-value.orange {
    background: linear-gradient(135deg, #ff8c42, #ff7a28);
}


.metric-controls {
    display: flex;
    gap: 10px;
}



/* ================= USER MANAGEMENT TABLE ================= */

.user-management-section {
    margin-top: 25px;
    background: white;
    border-radius: 0;
    box-shadow: none;
}

.ums-filter-bar {
    background: #28a745;
    padding: 15px 25px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 3px solid #e0e0e0;
}

.filter-left {
    display: flex;
    align-items: center;
    gap: 15px;
}

.filter-label {
    color: white;
    font-weight: 600;
    font-size: 14px;
}

.filter-dropdown {
    padding: 8px 15px;
    border: 1px solid #ddd;
    border-radius: 4px;
    background: white;
    font-weight: 600;
    font-size: 13px;
    cursor: pointer;
    min-width: 120px;
}

.filter-right {
    display: flex;
    align-items: center;
    gap: 10px;
}

.filter-search {
    padding: 8px 15px;
    border: 1px solid #ddd;
    border-radius: 4px;
    width: 250px;
    font-size: 13px;
}

.search-icon-btn {
    background: transparent;
    border: none;
    font-size: 18px;
    cursor: pointer;
    color: white;
}

.ums-table-wrapper {
    overflow-x: auto;
    background: white;
}

.ums-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 1400px;
}

.ums-table thead {
    background: #f5f5f5;
}

.ums-table th {
    padding: 15px 12px;
    text-align: left;
    font-weight: 700;
    font-size: 12px;
    color: #333;
    border-bottom: 2px solid #e0e0e0;
}

.ums-table td {
    padding: 15px 12px;
    border-bottom: 1px solid #f0f0f0;
    font-size: 13px;
    color: #333;
}

.ums-table tbody tr:hover {
    background: #fafafa;
}

.ums-avatar {
    width: 50px;
    height: 50px;
    border-radius: 8px;
    object-fit: cover;
}

.role-badge {
    display: inline-block;
    padding: 6px 14px;
    border-radius: 12px;
    font-size: 11px;
    font-weight: 700;
    color: white;
    text-transform: uppercase;
}

.role-badge.role-resident {
    background: #28a745;
}

.role-badge.role-official {
    background: #ff8c42;
}

.action-buttons {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}

.btn-action {
    padding: 7px 12px;
    border: none;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s ease;
}

/* Restrict Button (Gray) */
.btn-restrict {
    background: #6c757d;
    color: white;
}
.btn-restrict:hover {
    background: #5a6268;
}

/* Change Password Button (Blue) */
.btn-password {
    background: #007bff;
    color: white;
}
.btn-password:hover {
    background: #0069d9;
}

/* Delete Button (Red) */
.btn-delete {
    background: #dc3545;
    color: white;
}
.btn-delete:hover {
    background: #c82333;
}
</style>