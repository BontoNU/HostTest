<template>
  <Head>
    <title>Event Assistance</title>
  </Head>

  <div class="app-container">
    <!-- Orange Header -->
    <div class="header-bar">
      <div class="header-content">
        <div class="logo-section">
          <img src="/assets/LOGO.png" alt="Logo" class="header-logo" />
        </div>
        <div class="header-actions">
          <img src="/assets/SETTINGS.png" alt="Settings" class="settings-btn-img" @click="toggleSettings" />
          <div v-if="showSettings" class="settings-dropdown">
            <Link href="#" class="settings-item" @click="closeSettings">Help Center</Link>
            <Link href="#" class="settings-item" @click="closeSettings">Terms & Conditions</Link>
            <Link href="#" class="settings-item" @click="logout">Sign Out</Link>
          </div>
        </div>
      </div>
    </div>

    <!-- Main Layout -->
    <div class="main-layout">
      <!-- Sidebar -->
      <div class="sidebar">
        <div class="profile-card">
          <img src="/assets/DEFAULT.jpg" alt="Profile" class="profile-avatar" />
          <div class="profile-info">
            <div class="profile-name">{{ user.name || 'Unknown User' }}</div>
            <div class="profile-role">{{ displayRole }}</div>
          </div>
        </div>

        <div class="nav-menu">
          <Link href="#" class="nav-item" :class="{ active: activeTab === 'posts' }" @click="navigateToPosts">
            📋 Posts
          </Link>
          <Link href="#" class="nav-item" :class="{ active: activeTab === 'documents' }" @click="navigateToDocuments">
            📄 Document Request
          </Link>
          <Link href="#" class="nav-item active" :class="{ active: activeTab === 'events' }" @click="setActiveTab('events')">
            🤝 Event Assistance
          </Link>
          <Link href="#" class="nav-item" :class="{ active: activeTab === 'notifications' }" @click="navigateToNotifications">
            🔔 Notifications
          </Link>
          <Link href="#" class="nav-item" :class="{ active: activeTab === 'profile' }" @click="navigateToProfile">
            👤 Profile
          </Link>
        </div>

        <button class="faq-btn" @click="openFAQ">❓ FAQs & Help Center</button>
      </div>

      <!-- Content Area -->
      <div class="content-area">
        <div class="main-content">
          <!-- Header -->
          <div class="event-header">
            <h2>Event Assistance</h2>
            <div class="header-icon">
              <img src="/assets/ICON.png" alt="iKONEK" class="small-logo" />
            </div>
          </div>

          <!-- View 1: Event Selection -->
          <div v-if="currentView === 'selection'" class="event-selection">
            <div class="event-types">
              <!-- Render event buttons -->
              <button
                v-for="eventName in eventNames"
                :key="eventName"
                class="event-type-btn"
                :class="{ active: selectedEventType === eventName }"
                @click="selectEvent(eventName)"
              >
                {{ eventName }}
              </button>
            </div>

            <div class="event-info">
              <h3 class="event-title">{{ selectedEventType }}</h3>
              <div v-if="selectedEventType === 'Court Reservation' && form.court_type" class="court-selected-note">
                Selected: <strong>{{ form.court_type }} Court</strong>
              </div>

              <div class="event-description">
                <p>{{ eventDescriptions[selectedEventType] }}</p>
              </div>

              <!-- Court Type Selection for Court Reservation -->
              <div v-if="selectedEventType === 'Court Reservation'" class="court-type-selection">
                <label class="court-type-label">Court Type <span class="required-star">*</span></label>
                <select v-model="form.court_type" class="form-input court-type-select" required>
                  <option value="">Select Court Type</option>
                  <option value="Open">Open Court</option>
                  <option value="Covered">Covered Court</option>
                </select>
              </div>

              <div class="requirements-section">
                <h4>REQUIREMENTS</h4>
                <ol class="requirements-list">
                  <li v-for="(req, index) in eventRequirements[selectedEventType]" :key="index">
                    {{ req }}
                  </li>
                </ol>
              </div>

              <!-- Terms and Conditions -->
              <div class="terms-section">
                <h4 class="terms-title">TERMS AND CONDITIONS</h4>
                <div class="terms-content" ref="termsContainer" @scroll="checkTermsScroll">
                  <p><strong>1. Reservation Policy:</strong> Court reservations are subject to availability and must be made at least 3 days in advance. Reservations are on a first-come, first-served basis.</p>
                  <p><strong>2. Cancellation Policy:</strong> Cancellations must be made at least 24 hours before the scheduled event. Failure to cancel may result in restrictions on future reservations.</p>
                  <p><strong>3. Usage Guidelines:</strong> Users are responsible for maintaining cleanliness and order during their event. Any damage to facilities will be charged to the reserving party.</p>
                  <p><strong>4. Time Restrictions:</strong> Events must end by 10:00 PM. Extended use requires special permission from barangay officials.</p>
                  <p><strong>5. Prohibited Activities:</strong> Smoking, alcohol consumption, gambling, and any illegal activities are strictly prohibited within the court premises.</p>
                  <p><strong>6. Liability:</strong> The barangay is not responsible for any personal injury or property damage that may occur during the event. Users participate at their own risk.</p>
                  <p><strong>7. Compliance:</strong> All users must comply with barangay ordinances and regulations. Violations may result in immediate termination of reservation and future restrictions.</p>
                  <p><strong>8. Documentation:</strong> Valid identification and supporting documents must be provided. False information will result in request rejection.</p>
                  <p><strong>9. Approval Process:</strong> All requests are subject to review and approval by barangay officials. Approval is not guaranteed and may take 2-3 business days.</p>
                </div>
                <div class="terms-checkbox-wrapper">
                  <label class="terms-checkbox-label">
                    <input 
                      type="checkbox" 
                      v-model="termsAccepted" 
                      :disabled="!hasScrolledToBottom"
                      class="terms-checkbox"
                    />
                    <span>I have read and agree to the Terms and Conditions</span>
                  </label>
                </div>
              </div>

              <button 
                class="request-btn" 
                :disabled="!termsAccepted || !canProceed" 
                @click="proceedToForm"
                :class="{ disabled: !termsAccepted || !canProceed }"
              >
                REQUEST ASSISTANCE
              </button>
            </div>
          </div>

          <!-- View 2: Request Form -->
          <div v-if="currentView === 'form'" class="request-form-container">
            <button class="back-btn" @click="backToSelection">◀ Back to Events</button>

            <h3 class="form-title">REQUEST FORM</h3>

            <div class="form-sections">
              <!-- Event Details -->
              <div class="form-section">
                <h4 class="section-title"><span class="icon">📅</span> Event Details</h4>
                
                <div class="event-details-grid">
                  <div class="dynamic-field-wrapper">
                    <div class="field-header">
                      <label class="field-label">
                        Event Date <span class="required-star">*</span>
                      </label>
                    </div>
                    <div class="field-input-wrapper">
                      <input type="date" v-model="form.event_date" :min="today" class="form-input" required />
                    </div>
                  </div>

                  <div class="dynamic-field-wrapper">
                    <div class="field-header">
                      <label class="field-label">
                        Event Time <span class="required-star">*</span>
                      </label>
                    </div>
                    <div class="field-input-wrapper">
                      <div class="time-input-row">
                        <div class="time-input-inline">
                          <span
                            v-if="testing && !form.event_time"
                            class="inline-placeholder"
                            @click="focusStartTime"
                          >Event Start</span>
                          <input
                            ref="startTimeInput"
                            type="time"
                            v-model="form.event_time"
                            class="form-input time-input"
                            aria-label="Event Start"
                            required
                          />
                        </div>
                        <div class="time-input-inline">
                          <span
                            v-if="testing && !form.end_time"
                            class="inline-placeholder"
                            @click="focusEndTime"
                          >Event End</span>
                          <input
                            ref="endTimeInput"
                            type="time"
                            v-model="form.end_time"
                            class="form-input time-input"
                            aria-label="Event End"
                            required
                          />
                        </div>
                      </div>
                    </div>
                  </div>

                  <div class="dynamic-field-wrapper">
                    <div class="field-header">
                      <label class="field-label">
                        Expected Attendees <span class="required-star">*</span>
                      </label>
                    </div>
                    <div class="field-input-wrapper">
                      <input type="number" v-model.number="form.attendees" placeholder="Enter number of attendees" class="form-input" required />
                    </div>
                  </div>
                </div>
              </div>

              <!-- Purpose and Documents - Generic for most events -->
              <div v-if="!['Tent and Tables Borrowing', 'Sports Equipment Borrowing', 'Sound System Borrowing'].includes(selectedEventType)" class="form-section">
                <h4 class="section-title"><span class="icon">📝</span> Purpose and Supporting Documents</h4>

                <div class="purpose-documents-grid">
                  <div class="dynamic-field-wrapper">
                    <div class="field-header">
                      <label class="field-label">
                        Purpose of Request <span class="required-star">*</span>
                      </label>
                    </div>
                    <div class="field-input-wrapper">
                      <select v-model="form.purpose" class="form-input" required>
                        <option value="">Select purpose of request</option>
                        <option v-for="(opt, idx) in purposeOptions" :key="idx" :value="opt">{{ opt }}</option>
                        <option value="Other">Other</option>
                      </select>
                    </div>
                  </div>

                  <div class="dynamic-field-wrapper">
                    <div class="field-header">
                      <label class="field-label">
                        Supporting Documents <span class="required-star">*</span>
                      </label>
                      <p class="field-description">Upload supporting documents for your event request</p>
                    </div>
                    <div class="field-input-wrapper">
                      <div class="upload-section">
                        <select v-model="form.document_type" class="form-input upload-select">
                          <option value="">Type of Supporting Document</option>
                          <option value="Valid ID">Valid ID</option>
                          <option value="Death Certificate">Death Certificate</option>
                          <option value="Medical Certificate">Medical Certificate</option>
                          <option value="Authorization Letter">Authorization Letter</option>
                          <option value="Barangay Clearance">Barangay Clearance</option>
                          <option value="Other">Other Documents</option>
                        </select>

                        <button class="upload-btn" @click="triggerMainFileUpload">UPLOAD</button>
                        <input
                          type="file"
                          ref="mainFileInput"
                          @change="handleMainFileUpload"
                          class="file-input-hidden"
                          accept="image/*,.pdf"
                          multiple
                          style="display:none"
                        />
                      </div>

                      <div v-if="mainUploadedNames.length > 0" class="uploaded-files-list">
                        <p class="uploaded-label">Uploaded Files:</p>
                        <div v-for="(file, index) in mainUploadedNames" :key="index" class="uploaded-file-item">
                          <span>{{ file }}</span>
                          <button class="remove-file" @click="removeMainFile(index)">✕</button>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>

                <div v-if="form.purpose === 'Other'" class="dynamic-field-wrapper">
                  <div class="field-header">
                    <label class="field-label">
                      Specify Purpose <span class="required-star">*</span>
                    </label>
                  </div>
                  <div class="field-input-wrapper">
                    <input type="text" v-model="form.others" placeholder="Please specify the purpose" class="form-input" required />
                  </div>
                </div>
              </div>

              <!-- Tent and Tables Borrowing - Specific Fields -->
              <div v-if="selectedEventType === 'Tent and Tables Borrowing'" class="form-section">
                <h4 class="section-title"><span class="icon">📋</span> Equipment Details</h4>

                <div class="purpose-documents-grid">
                  <div class="dynamic-field-wrapper">
                    <div class="field-header">
                      <label class="field-label">
                        Number of Tents Needed <span class="required-star">*</span>
                      </label>
                    </div>
                    <div class="field-input-wrapper">
                      <input type="number" v-model.number="form.extra_fields.tent_count" placeholder="Enter number of tents" class="form-input" min="0" required />
                    </div>
                  </div>

                  <div class="dynamic-field-wrapper">
                    <div class="field-header">
                      <label class="field-label">
                        Number of Tables Needed <span class="required-star">*</span>
                      </label>
                    </div>
                    <div class="field-input-wrapper">
                      <input type="number" v-model.number="form.extra_fields.table_count" placeholder="Enter number of tables" class="form-input" min="0" required />
                    </div>
                  </div>
                </div>

                <div class="dynamic-field-wrapper">
                  <div class="field-header">
                    <label class="field-label">
                      Number of Chairs Needed <span class="required-star">*</span>
                    </label>
                  </div>
                  <div class="field-input-wrapper">
                    <input type="number" v-model.number="form.extra_fields.chair_count" placeholder="Enter number of chairs" class="form-input" min="0" required />
                  </div>
                </div>

                <div class="dynamic-field-wrapper">
                  <div class="field-header">
                    <label class="field-label">
                      Purpose of Use <span class="required-star">*</span>
                    </label>
                  </div>
                  <div class="field-input-wrapper">
                    <textarea v-model="form.extra_fields.purpose_of_use" placeholder="Describe the purpose for borrowing these items" rows="3" class="form-textarea" required></textarea>
                  </div>
                </div>
              </div>

              <!-- Sports Equipment Borrowing - Specific Fields -->
              <div v-if="selectedEventType === 'Sports Equipment Borrowing'" class="form-section">
                <h4 class="section-title"><span class="icon">⚽</span> Equipment Details</h4>

                <div class="dynamic-field-wrapper">
                  <div class="field-header">
                    <label class="field-label">
                      Type of Sport <span class="required-star">*</span>
                    </label>
                  </div>
                  <div class="field-input-wrapper">
                    <select v-model="form.extra_fields.sport_type" class="form-input" required>
                      <option value="">Select Sport Type</option>
                      <option value="Basketball">Basketball</option>
                      <option value="Volleyball">Volleyball</option>
                      <option value="Badminton">Badminton</option>
                      <option value="Table Tennis">Table Tennis</option>
                      <option value="Chess">Chess</option>
                      <option value="Other">Other</option>
                    </select>
                  </div>
                </div>

                <div class="dynamic-field-wrapper">
                  <div class="field-header">
                    <label class="field-label">
                      Specific Equipment Needed <span class="required-star">*</span>
                    </label>
                    <p class="field-description">List the specific equipment items you need (e.g., 2 basketballs, 1 volleyball net, etc.)</p>
                  </div>
                  <div class="field-input-wrapper">
                    <textarea v-model="form.extra_fields.equipment_list" placeholder="Example: 2 basketballs, 1 volleyball, 1 badminton racket" rows="4" class="form-textarea" required></textarea>
                  </div>
                </div>

                <div class="dynamic-field-wrapper">
                  <div class="field-header">
                    <label class="field-label">
                      Purpose of Use <span class="required-star">*</span>
                    </label>
                  </div>
                  <div class="field-input-wrapper">
                    <textarea v-model="form.extra_fields.purpose_of_use" placeholder="Describe the purpose for borrowing these equipment" rows="3" class="form-textarea" required></textarea>
                  </div>
                </div>
              </div>

              <!-- Sound System Borrowing - Specific Fields -->
              <div v-if="selectedEventType === 'Sound System Borrowing'" class="form-section">
                <h4 class="section-title"><span class="icon">🔊</span> Equipment Details</h4>

                <div class="purpose-documents-grid">
                  <div class="dynamic-field-wrapper">
                    <div class="field-header">
                      <label class="field-label">
                        Number of Speakers Needed <span class="required-star">*</span>
                      </label>
                    </div>
                    <div class="field-input-wrapper">
                      <input type="number" v-model.number="form.extra_fields.speaker_count" placeholder="Enter number of speakers" class="form-input" min="0" required />
                    </div>
                  </div>

                  <div class="dynamic-field-wrapper">
                    <div class="field-header">
                      <label class="field-label">
                        Number of Microphones Needed <span class="required-star">*</span>
                      </label>
                    </div>
                    <div class="field-input-wrapper">
                      <input type="number" v-model.number="form.extra_fields.microphone_count" placeholder="Enter number of microphones" class="form-input" min="0" required />
                    </div>
                  </div>
                </div>

                <div class="dynamic-field-wrapper">
                  <div class="field-header">
                    <label class="field-label">
                      Additional Equipment Needed <span class="optional-text">(Optional)</span>
                    </label>
                    <p class="field-description">Specify any additional audio equipment needed (e.g., mixer, cables, stands, etc.)</p>
                  </div>
                  <div class="field-input-wrapper">
                    <textarea v-model="form.extra_fields.additional_equipment" placeholder="Example: Audio mixer, extension cables, microphone stands" rows="3" class="form-textarea"></textarea>
                  </div>
                </div>

                <div class="dynamic-field-wrapper">
                  <div class="field-header">
                    <label class="field-label">
                      Purpose of Use <span class="required-star">*</span>
                    </label>
                  </div>
                  <div class="field-input-wrapper">
                    <textarea v-model="form.extra_fields.purpose_of_use" placeholder="Describe the purpose for borrowing the sound system" rows="3" class="form-textarea" required></textarea>
                  </div>
                </div>

                <div class="dynamic-field-wrapper">
                  <div class="field-header">
                    <label class="field-label">
                      Need Technical Assistance? <span class="optional-text">(Optional)</span>
                    </label>
                  </div>
                  <div class="field-input-wrapper">
                    <select v-model="form.extra_fields.need_technician" class="form-input">
                      <option value="">Select</option>
                      <option value="Yes">Yes, I need technical assistance</option>
                      <option value="No">No, I can handle it myself</option>
                    </select>
                  </div>
                </div>
              </div>

              <!-- Event Location - Conditional based on event type -->
              <div class="form-section">
                <h4 class="section-title"><span class="icon">📍</span> Location Details</h4>

                <div v-if="selectedEventType === 'Court Reservation'" class="dynamic-field-wrapper">
                  <div class="field-header">
                    <label class="field-label">
                      Court Location <span class="required-star">*</span>
                    </label>
                  </div>
                  <div class="field-input-wrapper">
                    <select v-model="form.location" class="form-input" required>
                      <option value="">Select Court Location</option>
                      <!-- Open Court Options -->
                      <option v-if="form.court_type === 'Open'" value="Bagsak Open Court">Bagsak Open Court</option>
                      <option v-if="form.court_type === 'Open'" value="Phase 5 Open Court">Phase 5 Open Court</option>
                      <option v-if="form.court_type === 'Open'" value="Phase 2 Open Court">Phase 2 Open Court</option>
                      <!-- Covered Court Options -->
                      <option v-if="form.court_type === 'Covered'" value="Phase 2 Covered Court">Phase 2 Covered Court</option>
                      <option v-if="form.court_type === 'Covered'" value="Phase 5Y Covered Court">Phase 5Y Covered Court</option>
                    </select>
                  </div>
                </div>

                <div v-else-if="selectedEventType === 'Community Hall Reservation'" class="dynamic-field-wrapper">
                  <div class="field-header">
                    <label class="field-label">
                      Community Hall Location <span class="required-star">*</span>
                    </label>
                  </div>
                  <div class="field-input-wrapper">
                    <select v-model="form.location" class="form-input" required>
                      <option value="">Select Community Hall Location</option>
                      <option value="Phase 2 Community Hall">Phase 2 Community Hall</option>
                      <option value="Phase 5 Community Hall">Phase 5 Community Hall</option>
                      <option value="Phase 5Y Community Hall">Phase 5Y Community Hall</option>
                    </select>
                  </div>
                </div>

                <div v-else class="dynamic-field-wrapper">
                  <div class="field-header">
                    <label class="field-label">
                      Event Location <span class="optional-text">(Optional)</span>
                    </label>
                  </div>
                  <div class="field-input-wrapper">
                    <input type="text" v-model="form.location" placeholder="Enter event location" class="form-input" />
                  </div>
                </div>
              </div>

            </div>

            <button class="submit-btn" :disabled="isSubmitting" @click="submitRequest">
              <span v-if="!isSubmitting">SUBMIT REQUEST</span>
              <span v-else>Submitting...</span>
            </button>
          </div>

          <!-- View 3: Success Confirmation -->
          <div v-if="currentView === 'success'" class="success-container">
            <div class="success-content">
              <div class="success-icon">
                <div class="checkmark">✓</div>
              </div>
              <h3 class="success-title">REQUEST SUBMITTED</h3>
              <p class="request-number">REQUEST NO. #{{ requestNumber }}</p>

              <div class="success-message">
                <p>You have successfully submitted your request for <span class="highlight">{{ selectedEventType }}</span>
                  <span v-if="selectedEventType === 'Court Reservation' && form.court_type"> — {{ form.court_type }} Court</span>.
                </p>
                <p>Your request is now being reviewed by the barangay officials. We will contact you within 2-3 business days regarding the status of your application.</p>
                <p>Your reference number is <span class="highlight">#{{ requestNumber }}</span>. Please keep this for tracking purposes.</p>
              </div>

              <button class="view-request-btn" @click="viewRequest">VIEW REQUEST</button>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { Link, usePage } from '@inertiajs/vue3'
import { Head, useForm } from '@inertiajs/vue3'
import { ref, computed, onMounted, onUnmounted, watch } from 'vue'
import { router } from '@inertiajs/vue3'
import axios from 'axios'

// ensure axios uses X-Requested-With and CSRF (Laravel default)
axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest'
const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
if (csrf) axios.defaults.headers.common['X-CSRF-TOKEN'] = csrf

// --- Inertia-shared auth user ---
const page = usePage()
const user = computed(() => page?.props?.value?.auth?.user ?? page?.props?.auth?.user ?? null)

// role map
const roleMap = {
  1: 'Resident', 2: 'Barangay Captain', 3: 'Barangay Secretary',
  4: 'Barangay Treasurer', 5: 'Barangay Kagawad',
  6: 'Sangguniang Kabataan Chairman', 7: 'Sangguniang Kabataan Kagawad',
  9: 'System Admin'
}
const displayRole = computed(() => {
  const id = user.value?.fk_role_id ?? user.value?.role_id ?? null
  return id ? (roleMap[id] ?? `Role ${id}`) : 'Resident'
})

// UI state
const showSettings = ref(false)
const activeTab = ref('events')
const currentView = ref('selection')
const selectedEventType = ref('Court Reservation')
const requestNumber = ref('')
const isSubmitting = ref(false)

// Terms and conditions
const termsAccepted = ref(false)
const hasScrolledToBottom = ref(false)
const termsContainer = ref(null)

const canProceed = computed(() => {
  if (selectedEventType.value === 'Court Reservation') {
    return form.court_type && termsAccepted.value && hasScrolledToBottom.value
  }
  return termsAccepted.value && hasScrolledToBottom.value
})

const checkTermsScroll = () => {
  if (!termsContainer.value) return
  const container = termsContainer.value
  const scrollTop = container.scrollTop
  const scrollHeight = container.scrollHeight
  const clientHeight = container.clientHeight
  
  // Check if scrolled to bottom (with 10px tolerance)
  if (scrollTop + clientHeight >= scrollHeight - 10) {
    hasScrolledToBottom.value = true
  }
}

// main file input ref + names
const mainFileInput = ref(null)
const mainUploadedNames = ref([])

// dynamic file names container
const dynamicFileNames = ref({})

// basic helper date
const today = new Date().toISOString().split('T')[0]

// PURPOSE options
const purposeOptions = [
  'Personal Celebration', 'Sports Activity', 'Barangay Escort', 'Community Event', 'Religious or Cultural Activity', 'Logistical Support'
]

// Use Inertia form so nested file uploads are handled (forceFormData true on post)
const form = useForm({
  event_type: selectedEventType.value,
  purpose: '',
  others: '',
  location: '',           // select or free-text location
  event_date: '',
  event_time: '',
  start_datetime: null,
  end_datetime: null,
  end_time: '', // computed end time
  attendees: null,
  document_type: '',
  documents: [],         // main uploaded files array (files will be attached)
  extra_fields: {},      // per-event dynamic fields; can contain file objects too
  court_type: ''         // court type for Court Reservation
})

// keep event_type synced
watch(selectedEventType, (v) => {
  form.event_type = v
  initExtraFieldsForEvent(v)
  // when user selects another event, clear court type and location
  if (v !== 'Court Reservation') {
    form.court_type = ''
  }
  // Clear location when switching between events (will be set by dropdown)
  if (v !== 'Court Reservation' && v !== 'Community Hall Reservation') {
    form.location = ''
  }
})

// Watch court_type to clear location when it changes
watch(() => form.court_type, () => {
  if (selectedEventType.value === 'Court Reservation') {
    form.location = '' // Clear select when court type changes
  }
})

// sample event list, descriptions and requirements (kept from original)
const eventNames = [
  'Court Reservation', 'Community Hall Reservation', 'Manpower Assistance', 'Tent and Tables Borrowing',
  'Sports Equipment Borrowing', 'Sound System Borrowing'
]

const eventDescriptions = {
    'Court Reservation': 'Ang Court Reservation ay para sa mga residente na nais gumamit ng barangay covered court para sa basketball, volleyball, o iba pang sports activities. Libre ito at maaaring i-schedule ayon sa availability at guidelines.',
    'Community Hall Reservation': 'Ang Community Hall ay available para sa meetings, seminars, trainings, at iba pang indoor activities. May aircon, sound system, at seating capacity na 100 persons. Libre itong gamitin basta may approved reservation.',
    'Sports Equipment Borrowing': 'Ang barangay ay may sports equipment tulad ng basketball, volleyball, chess set, at iba pa na maaaring hiramin ng mga residente. Libre itong ipagamit at inaasahang ibalik sa maayos na kondisyon.',
    'Sound System Borrowing': 'Maaaring hiramin nang libre ang sound system ng barangay para sa events, programs, o gatherings. Kasama dito ang speakers, microphone, at basic audio equipment. Maaaring maglaan ng technician para sa mas malalaking events depende sa availability.',
    'Manpower Assistance': 'Nagbibigay ang barangay ng manpower assistance para sa events o activities na nangangailangan ng marshals, utility personnel, o event helpers. Libre ang serbisyong ito ngunit nakadepende sa availability kaya kinakailangan ang early request.',
    'Tent and Tables Borrowing': 'May available na tents, tables, at chairs ang barangay na maaaring hiramin nang libre para sa outdoor events, birthday parties, o family gatherings. Limitado ang quantity kaya inirerekomenda ang advance reservation.'
}


const eventRequirements = {
    'Court Reservation': [
        '• Valid ID of the event organizer',
        '• List of game/activity schedule and participants',
    ],
    'Community Hall Reservation': [
        '• Valid ID of the event organizer',
        '• List of event schedule and attendees',
    ],
    'Manpower Assistance': [
        '• Valid ID of the event organizer',
        '• Detailed event plan and manpower requirements',
    ],
    'Sports Equipment Borrowing': [
        '• Valid ID of the equipment borrower',
        '• List of game/activity schedule and participants',
    ],
    'Sound System Borrowing': [
        '• Valid ID of the equipment borrower',
        '• Detailed event plan and sound system requirements',
    ],
    'Tent and Tables Borrowing': [
        '• Valid ID of the equipment borrower',
        '• Detailed event plan and sound system requirements',
    ],
}

// Define dynamic per-event fields (same as before)
const eventFields = {
  'Funeral Assistance': [
    { name: 'death_certificate', label: 'Death Certificate', type: 'file', required: true, accept: '.pdf,image/*' },
    { name: 'relation_to_deceased', label: 'Relation to Deceased', type: 'text', required: true },
    { name: 'funeral_service_contract', label: 'Funeral Service Contract (if any)', type: 'file', required: false, accept: '.pdf' }
  ],

  'Court Reservation': [
    { name: 'waiver_form', label: 'Waiver Form', type: 'file', required: true, accept: '.pdf' },
    { name: 'tournament_type', label: 'Tournament Type', type: 'select', required: false, options: ['Basketball', 'Volleyball', 'Badminton', 'Other'], placeholder: 'Select tournament type' },
  ],

  'Covered Court Event': [
    { name: 'event_proposal', label: 'Event Proposal / Details', type: 'file', required: true, accept: '.pdf' },
    { name: 'organizer_contact', label: 'Organizer Contact Number', type: 'text', required: true }
  ],

  'Community Hall Reservation': [
    { name: 'purpose_letter', label: 'Purpose of Use Letter', type: 'file', required: true, accept: '.pdf' },
    { name: 'expected_guests', label: 'Expected Guests', type: 'number', required: false }
  ],

  'Medical Mission Assistance': [
    { name: 'medical_records', label: 'Medical Records (if available)', type: 'file', required: false, accept: '.pdf,image/*' },
    { name: 'target_group', label: 'Target Group', type: 'select', required: true, options: ['Children', 'Adults', 'Senior Citizens', 'All'], placeholder: 'Select target group' }
  ],

  'Feeding Program Request': [
    { name: 'organization_certificate', label: 'Organization Certificate', type: 'file', required: false, accept: '.pdf' },
    { name: 'list_of_beneficiaries', label: 'List of Beneficiaries (file)', type: 'file', required: true, accept: '.pdf' }
  ],

  'Sports Equipment Lending': [
    { name: 'equipment_list', label: 'Equipment List (what you want to borrow)', type: 'textarea', required: true },
    { name: 'deposit_receipt', label: 'Deposit Receipt', type: 'file', required: false, accept: '.pdf,image/*' }
  ],

  'Sound System Rental': [
    { name: 'rental_hours', label: 'Number of Hours', type: 'number', required: true },
    { name: 'technician_request', label: 'Need Technician?', type: 'select', required: false, options: ['Yes','No'] }
  ],

  'Tent and Tables Rental': [
    { name: 'quantity_needed', label: 'Quantity Needed (tents/tables/chairs)', type: 'text', required: true },
    { name: 'rental_deposit', label: 'Rental Deposit Proof', type: 'file', required: false, accept: '.pdf,image/*' }
  ],

  'Ambulance Service Request': [
    { name: 'patient_name', label: 'Patient Name', type: 'text', required: true },
    { name: 'medical_certificate', label: 'Medical Certificate / Referral', type: 'file', required: false, accept: '.pdf,image/*' }
  ],

  'Disaster Relief Assistance': [
    { name: 'incident_report', label: 'Incident Report / BLOTTER', type: 'file', required: true, accept: '.pdf,image/*' },
    { name: 'photos_of_damage', label: 'Photos of Damage', type: 'file', required: false, accept: 'image/*' }
  ],

  'Livelihood Program Application': [
    { name: 'livelihood_proposal', label: 'Livelihood Proposal', type: 'file', required: true, accept: '.pdf' },
    { name: 'proof_low_income', label: 'Proof of Low Income (if required)', type: 'file', required: false, accept: '.pdf,image/*' }
  ]
}

// computed fields for current event
const currentEventFields = computed(() => eventFields[selectedEventType.value] ?? [])

// initialize extra_fields keys so UI bindings are ready
const initExtraFieldsForEvent = (eventName) => {
  form.extra_fields = form.extra_fields || {}
  const defs = eventFields[eventName] ?? []
  defs.forEach(f => {
    if (form.extra_fields[f.name] === undefined) {
      form.extra_fields[f.name] = f.type === 'checkbox' ? [] : null
    }
    if (!dynamicFileNames.value[f.name]) dynamicFileNames.value[f.name] = ''
  })
}

// initialize default selected
initExtraFieldsForEvent(selectedEventType.value)

// checkbox toggle helper
const toggleCheckbox = (fieldName, value, checked) => {
  if (!Array.isArray(form.extra_fields[fieldName])) form.extra_fields[fieldName] = []
  const idx = form.extra_fields[fieldName].indexOf(value)
  if (checked && idx === -1) form.extra_fields[fieldName].push(value)
  if (!checked && idx !== -1) form.extra_fields[fieldName].splice(idx, 1)
}

// main file uploads handlers (multiple)
const triggerMainFileUpload = () => {
  if (mainFileInput.value && typeof mainFileInput.value.click === 'function') mainFileInput.value.click()
}
const handleMainFileUpload = (e) => {
  const files = Array.from(e.target.files || [])
  // store file objects in form.documents array (Inertia will package them when forceFormData is used)
  form.documents = form.documents || []
  files.forEach(f => {
    form.documents.push(f)
    mainUploadedNames.value.push(f.name)
  })
}

// remove main file
const removeMainFile = (index) => {
  form.documents.splice(index, 1)
  mainUploadedNames.value.splice(index, 1)
}

// dynamic file handlers for per-event fields
const triggerDynamicFileUpload = (fieldName) => {
  const els = document.getElementsByTagName('input')
  let found = null
  for (const el of els) {
    if (el.getAttribute('ref') === `dynFile_${fieldName}`) { found = el; break }
  }
  (found)?.click()
}

const handleDynamicFileUpload = (e, fieldName) => {
  const file = (e.target.files && e.target.files[0]) || null
  if (!file) return
  // store file object in form.extra_fields[fieldName] — will be handled by FormData
  form.extra_fields = { ...form.extra_fields, [fieldName]: file }
  dynamicFileNames.value = { ...dynamicFileNames.value, [fieldName]: file.name }
}

const removeDynamicFile = (fieldName) => {
  // Remove file from form
  form.extra_fields = { ...form.extra_fields, [fieldName]: null }
  // Clear filename display
  dynamicFileNames.value = { ...dynamicFileNames.value, [fieldName]: '' }
  // Reset file input
  const input = document.querySelector(`input[ref="dynFile_${fieldName}"]`)
  if (input) input.value = ''
}

// navigation & UI helpers (kept from your original)
const toggleSettings = () => { showSettings.value = !showSettings.value }
const closeSettings = () => { showSettings.value = false }
const logout = () => { showSettings.value = false; router.visit(route('login')) }
const setActiveTab = (tab) => { activeTab.value = tab }
const navigateToPosts = () => { activeTab.value = 'posts'; router.visit(route('announcement_resident')) }
const navigateToDocuments = () => { activeTab.value = 'documents'; router.visit(route('document_request_select_resident')) }
const navigateToProfile = () => { activeTab.value = 'profile'; router.visit(route('profile_resident')) }
const navigateToNotifications = () => { activeTab.value = 'notifications'; router.visit(route('notification_request_resident')) }
const openFAQ = () => { router.visit(route('help_center_resident')) }

// add these refs near other refs (e.g., mainFileInput)
const startTimeInput = ref(null)
const endTimeInput = ref(null)

// focus helpers used by the placeholder so clicking it focuses the native time input
const focusStartTime = () => {
  if (startTimeInput.value && typeof startTimeInput.value.focus === 'function') {
    startTimeInput.value.focus()
  }
}
const focusEndTime = () => {
  if (endTimeInput.value && typeof endTimeInput.value.focus === 'function') {
    endTimeInput.value.focus()
  }
}

// Event selection helpers
const selectEvent = (eventType) => {
  selectedEventType.value = eventType
  if (eventType !== 'Court Reservation') {
    form.court_type = '' // clear any earlier court-type when switching to other events
  }
  initExtraFieldsForEvent(eventType)
}

const proceedToForm = () => {
  // if user chose the court reservation, require selecting Open/Covered before proceeding
  if (selectedEventType.value === 'Court Reservation' && !form.court_type) {
    alert('Please select a Court Type (Open or Covered) before proceeding.')
    return
  }

  initExtraFieldsForEvent(selectedEventType.value)
  currentView.value = 'form'
}

const backToSelection = () => {
  currentView.value = 'selection'
}

// basic submission with dynamic validation and Inertia POST (forceFormData)
const testing = true // flip to false to enable stricter client validation

// helper to format date-time into "YYYY-MM-DD HH:MM:SS"
const formatToSqlDatetime = (dateStr, timeStr) => {
  if (!dateStr || !timeStr) return null
  const pad = n => String(n).padStart(2, '0')
  // dateStr expected 'YYYY-MM-DD', timeStr expected 'HH:MM' or 'HH:MM:SS'
  const [hh, mm, ss] = (timeStr.split(':').concat(['00'])).slice(0,3)
  const [y, m, d] = dateStr.split('-')
  return `${y}-${pad(m)}-${pad(d)} ${pad(hh)}:${pad(mm)}:${pad(ss)}`
}

const submitRequest = async () => {
  // Basic validation
  if (!form.purpose) { 
    alert('Please select a purpose'); 
    return 
  }
  
  if (!form.event_date || !form.event_time) { 
    alert('Please specify event date and time'); 
    return 
  }
  
  if (!form.location) { 
    alert('Please specify location'); 
    return 
  }

  // Validate court type for Court Reservation
  if (selectedEventType.value === 'Court Reservation' && !form.court_type) {
    alert('Please select a Court Type (Open or Covered)')
    return
  }

  // Validate attendees
  if (!form.attendees || form.attendees < 0) {
    alert('Please enter a valid number of attendees')
    return
  }

  // Validate documents for events that require them
  if (!['Tent and Tables Borrowing', 'Sports Equipment Borrowing', 'Sound System Borrowing'].includes(selectedEventType.value)) {
    if (!form.documents || form.documents.length === 0) {
      alert('Please upload at least one supporting document')
      return
    }
  }

  if (isSubmitting.value) return
  isSubmitting.value = true

  try {
    const fd = new FormData()

    // Map frontend field names to backend field names
    // Backend expects: purpose, other_purpose, event_location, event_date, event_start, event_end, expected_attendees, documents
    
    // Required fields - ensure purpose is valid (backend doesn't accept "Other")
    // If user selected "Other", we need to use one of the allowed purposes and put the custom text in other_purpose
    let purposeToSend = form.purpose
    if (form.purpose === 'Other') {
      // Backend doesn't accept "Other", so use a default and put the custom text in other_purpose
      purposeToSend = 'Personal Celebration' // Default fallback
      if (form.others) {
        fd.append('other_purpose', form.others)
      }
    }
    fd.append('purpose', purposeToSend)
    
    fd.append('event_location', form.location)
    fd.append('event_date', form.event_date)
    
    // Format event_start as HH:MM:SS (backend expects time string)
    const formatTime = (timeStr) => {
      if (!timeStr) return null
      const parts = timeStr.split(':')
      if (parts.length >= 2) {
        const pad = n => String(n).padStart(2, '0')
        return `${pad(parts[0])}:${pad(parts[1])}:${parts[2] || '00'}`
      }
      return timeStr
    }
    
    fd.append('event_start', formatTime(form.event_time) || form.event_time)
    
    // Use user-provided end_time if available, otherwise calculate (1 hour after start)
    if (form.end_time) {
      // User provided end time, use it
      fd.append('event_end', formatTime(form.end_time))
    } else if (form.event_date && form.event_time) {
      // Calculate end time (1 hour after start)
      const start = new Date(`${form.event_date}T${form.event_time}`)
      const end = new Date(start.getTime() + 60 * 60 * 1000) // 1 hour
      const pad = n => String(n).padStart(2, '0')
      const eventEnd = `${pad(end.getHours())}:${pad(end.getMinutes())}:${pad(end.getSeconds())}`
      fd.append('event_end', eventEnd)
    }
    
    fd.append('expected_attendees', form.attendees || 0)
    
    // fk_valid_id_type (nullable, defaults to 0 in controller)
    if (form.document_type) {
      // Map document_type to fk_valid_id_type if needed
      // For now, just send 0 as default (controller handles this)
      fd.append('fk_valid_id_type', 0)
    }

    // Append multiple documents as documents[]
    if (Array.isArray(form.documents) && form.documents.length > 0) {
      form.documents.forEach(file => {
        if (file instanceof File) {
          fd.append('documents[]', file)
        }
      })
    }

    // Append extra_fields if they exist and have values
    if (form.extra_fields && typeof form.extra_fields === 'object') {
      const hasExtraFields = Object.keys(form.extra_fields).some(key => {
        const val = form.extra_fields[key]
        return val !== null && val !== undefined && val !== '' && 
               !(Array.isArray(val) && val.length === 0)
      })
      
      if (hasExtraFields) {
        Object.keys(form.extra_fields).forEach(key => {
          const val = form.extra_fields[key]
          if (val === null || val === undefined || val === '') return
          if (Array.isArray(val) && val.length === 0) return

          if (val instanceof File) {
            fd.append(`extra_fields[${key}]`, val)
          } else if (Array.isArray(val)) {
            val.forEach(v => {
              if (v !== null && v !== undefined) {
                fd.append(`extra_fields[${key}][]`, v)
              }
            })
          } else {
            // Convert to string for non-file values
            fd.append(`extra_fields[${key}]`, String(val))
          }
        })
      }
    }
    
    // Debug: Log what we're sending (excluding files)
    console.log('Submitting form data:', {
      purpose: purposeToSend,
      other_purpose: form.purpose === 'Other' ? form.others : null,
      event_location: form.location,
      event_date: form.event_date,
      event_start: formatTime(form.event_time) || form.event_time,
      expected_attendees: form.attendees || 0,
      documents_count: Array.isArray(form.documents) ? form.documents.length : 0
    })

    // Get route URL - handle both Ziggy route() and fallback
    let url
    try {
      if (typeof route === 'function') {
        url = route('event_assist.store')
      } else if (window.route && typeof window.route === 'function') {
        url = window.route('event_assist.store')
      } else {
        // Fallback to direct URL (matches routes/web.php)
        url = '/event-assistance'
      }
    } catch (e) {
      console.warn('Route helper not available, using fallback URL:', e)
      url = '/event-assistance'
    }

    // POST to Laravel endpoint
    const res = await axios.post(url, fd, {
      headers: { 
        'Content-Type': 'multipart/form-data',
        'Accept': 'application/json'
      }
    })

    // Extract ticket from response
    const ticket = res?.data?.ticket || res?.data?.request_number || null
    
    if (ticket) {
      requestNumber.value = typeof ticket === 'number' ? `EA-${String(ticket).padStart(3, '0')}` : ticket
      currentView.value = 'success'
    } else {
      throw new Error('No ticket number received from server')
    }
  } catch (err) {
    console.error('Submit error:', err)
    console.error('Error details:', {
      message: err.message,
      response: err.response?.data,
      status: err.response?.status
    })
    
    if (err.response) {
      // Server responded with error
      if (err.response.status === 422) {
        const errors = err.response.data?.errors || {}
        const errorKeys = Object.keys(errors)
        if (errorKeys.length > 0) {
          const firstError = errors[errorKeys[0]]
          const errorMsg = Array.isArray(firstError) ? firstError[0] : firstError
          alert(errorMsg || 'Validation error. Please check the form and try again.')
        } else {
          alert('Validation error. Please check the form and try again.')
        }
      } else if (err.response.status === 500) {
        // Show more detailed error message if available
        const errorMsg = err.response.data?.message || 'Server error. Please try again later.'
        console.error('Server error details:', errorMsg)
        alert(`Server error: ${errorMsg}\n\nPlease check the console for more details or contact support.`)
      } else {
        const errorMsg = err.response.data?.message || 'An error occurred while submitting. Please try again.'
        alert(errorMsg)
      }
    } else if (err.request) {
      // Request was made but no response received
      alert('Network error. Please check your connection and try again.')
    } else {
      // Error in request setup
      alert('An error occurred while submitting. Please try again.')
    }
  } finally {
    isSubmitting.value = false
  }
}


const viewRequest = () => { 
  currentView.value = 'selection'; 
  alert(`Viewing request #${requestNumber.value}`) 
  router.visit(route('notification_request_resident'))
}

const handleClickOutside = (event) => {
  if (!event.target.closest('.header-actions')) showSettings.value = false
}

onMounted(() => {
  document.addEventListener('click', handleClickOutside)
  activeTab.value = 'events'
})

onUnmounted(() => {
  document.removeEventListener('click', handleClickOutside)
})
</script>


<style scoped>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

.event-type-wrapper { display: inline-block; margin: 6px; position: relative; }
/* Court options removed - using dropdown instead */
.court-selected-note { margin:6px 0; color:#333; }

/* Dynamic Fields Styling - matching document request */
.dynamic-field-wrapper {
    margin-bottom: 20px;
    padding: 20px;
    background: white;
    border-radius: 12px;
    border: 1px solid rgba(0,0,0,0.05);
    transition: all 0.3s ease;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

.dynamic-field-wrapper:hover {
    border-color: #ff8c42;
    box-shadow: 0 4px 12px rgba(255, 140, 66, 0.15);
    transform: translateY(-1px);
}

.field-header {
    margin-bottom: 12px;
}

.field-label {
    display: block;
    font-size: 15px;
    font-weight: 700;
    color: #333;
    margin-bottom: 6px;
}

.required-star {
    color: #e74c3c;
    font-size: 16px;
    margin-left: 4px;
    font-weight: 700;
}

.optional-text {
    color: #999;
    font-size: 13px;
    font-weight: 500;
    margin-left: 8px;
}

.field-description {
    font-size: 13px;
    color: #666;
    margin-top: 4px;
    line-height: 1.5;
    font-style: italic;
}

.field-input-wrapper {
    width: 100%;
}

/* File Uploads Grid Layout */
.file-uploads-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 20px;
    margin-top: 20px;
}

.file-upload-item {
    background: white;
    border-radius: 12px;
    border: 1px solid rgba(0,0,0,0.05);
    padding: 15px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    transition: all 0.3s ease;
}

.file-upload-item:hover {
    border-color: #ff8c42;
    box-shadow: 0 4px 12px rgba(255, 140, 66, 0.15);
    transform: translateY(-1px);
}

.file-upload-header {
    margin-bottom: 10px;
}

.file-upload-label {
    display: block;
    font-size: 14px;
    font-weight: 700;
    color: #333;
    margin-bottom: 4px;
}

.file-upload-description {
    font-size: 12px;
    color: #666;
    margin-top: 4px;
    line-height: 1.4;
    font-style: italic;
}

.file-upload-controls {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.upload-btn-dynamic {
    background: linear-gradient(135deg, #2bb24a, #239640);
    color: white;
    border: none;
    padding: 8px 16px;
    border-radius: 8px;
    font-weight: 600;
    font-size: 12px;
    cursor: pointer;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    justify-content: center;
    width: auto;
    min-width: 100px;
    box-shadow: 0 2px 8px rgba(43, 178, 74, 0.3);
}

.upload-btn-dynamic:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(43, 178, 74, 0.4);
}

.upload-icon {
    font-size: 18px;
}

.uploaded-file-info-compact {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 8px 12px;
    background: linear-gradient(135deg, #e8f5e9, #c8e6c9);
    border-radius: 6px;
    border: 1px solid #4caf50;
    box-shadow: 0 1px 4px rgba(76, 175, 80, 0.2);
    font-size: 12px;
}

.file-checkmark {
    color: #4caf50;
    font-size: 18px;
    font-weight: 700;
}

.file-name-compact {
    flex: 1;
    color: #2e7d32;
    font-weight: 600;
    font-size: 12px;
    word-break: break-all;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.remove-file-btn-small {
    background: #e74c3c;
    color: white;
    border: none;
    width: 24px;
    height: 24px;
    border-radius: 50%;
    cursor: pointer;
    font-size: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s;
    flex-shrink: 0;
}

.remove-file-btn-small:hover {
    background: #c0392b;
    transform: scale(1.1);
}

.checkbox-group {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.checkbox-label {
    display: flex;
    align-items: center;
    gap: 10px;
    cursor: pointer;
    padding: 10px;
    border-radius: 8px;
    transition: all 0.3s ease;
}

.checkbox-label:hover {
    background: linear-gradient(135deg, #fff7ef, #ffede0);
    transform: translateX(3px);
}

.checkbox-label input[type="checkbox"] {
    width: 18px;
    height: 18px;
    cursor: pointer;
    accent-color: #ff8c42;
}

.checkbox-label span {
    font-size: 14px;
    color: #333;
    font-weight: 500;
}

/* Legacy styles for backward compatibility */
.dynamic-field { 
    margin-bottom: 1rem; 
}
.checkbox-label { display:block; margin-bottom:.25rem; }
.uploaded-files-list { margin-top:.5rem; }
.uploaded-file-item { display:flex; align-items:center; gap:.5rem; margin-bottom:.25rem; }
.remove-file { border:none; background:transparent; cursor:pointer; color:#900; }

.app-container {
    min-height: 100vh;
    width: 100vw;
    background: url('/assets/BG MAIN.png') no-repeat center center fixed;
    background-size: cover;
    display: flex;
    flex-direction: column;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
}

.header-bar {
    background: linear-gradient(135deg, #2e2e2e, #2e2e2e);
    color: white;
    padding: 5px 0;
    box-shadow: 0 4px 15px rgba(255, 140, 66, 0.3);
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    z-index: 1000;
}

.header-content {
    width: 100%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0 10px;
}

.header-logo {
    width: 180px;
    height: 60px;
}

.header-actions {
    position: relative;
}

.settings-btn-img {
    margin-right: 30px;
    width: 30px;
    cursor: pointer;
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
    overflow: hidden;
}

.settings-item {
    display: block;
    padding: 15px 20px;
    text-decoration: none;
    color: #333;
    border-bottom: 1px solid #f0f0f0;
    cursor: pointer;
    font-weight: 500;
}

.settings-item:hover {
    background: #fff7ef;
    color: #ff8c42;
}

.main-layout {
    flex: 1;
    display: grid;
    grid-template-columns: 300px 1fr;
    gap: 25px;
    margin-top: 70px;
    padding: 25px 30px;
}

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
    box-shadow: 0 8px 25px rgba(255, 140, 66, 0.3);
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
    background: #239640;
    padding: 4px 12px;
    border-radius: 15px;
    display: inline-block;
    font-weight: 600;
    backdrop-filter: blur(10px);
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
    color: #ff8c42;
    font-weight: 600;
    border-left: 4px solid #ff8c42;
}

.faq-btn {
    width: 100%;
    background: #ff8c42;
    color: white;
    border: none;
    padding: 15px 20px;
    border-radius: 12px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    font-size: 14px;
}

.content-area {
    display: flex;
    flex-direction: column;
}

.main-content {
    background: white;
    border-radius: 15px;
    overflow: hidden;
    box-shadow: 0 8px 25px rgba(0,0,0,0.08);
}

.event-header {
    background: linear-gradient(135deg, #2bb24a, #239640);
    color: white;
    padding: 16px 25px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    position: relative;
}

.event-header h2 {
    font-size: 22px;
    font-weight: 700;
}

.small-logo {
    width: 28px;
    height: 28px;
    border-radius: 6px;
    padding: 3px;
}

.event-selection {
    display: grid;
    grid-template-columns: 320px 1fr;
    min-height: 600px;
}

.event-types {
    background: #f8f9fa;
    border-right: 1px solid #e0e0e0;
    padding: 20px 0;
    display: flex;
    flex-direction: column;
    gap: 5px;
    max-height: calc(100vh - 250px);
    overflow-y: auto;
}

.event-type-btn {
    background: transparent;
    border: none;
    padding: 15px 25px;
    text-align: left;
    font-size: 14px;
    font-weight: 600;
    color: #666;
    cursor: pointer;
    border-left: 4px solid transparent;
    transition: all 0.2s;
}

.event-type-btn:hover {
    background: #fff;
    color: #ff8c42;
}

.event-type-btn.active {
    background: linear-gradient(135deg, #ff8c42, #ff7a28);
    color: white;
    border-left-color: #ff8c42;
}

.event-info {
    padding: 40px;
    overflow-y: auto;
    max-height: calc(100vh - 250px);
}

.event-title {
    font-size: 40px;
    font-weight: 700;
    color: #333;
    margin-bottom: 25px;
}

.event-description {
    font-size: 20px;
    line-height: 1.8;
    color: #555;
    margin-bottom: 30px;
    text-align: justify;
}

.requirements-section h4 {
    color: #2bb24a;
    font-size: 25px;
    font-weight: 700;
    margin-bottom: 15px;
}

.requirements-list {
    list-style-position: inside;
    color: #333;
    font-size: 18px;
    line-height: 2;
    font-weight: 600;
    margin-bottom: 40px;
}

/* Court Type Selection */
.court-type-selection {
    margin: 20px 0;
    padding: 15px;
    background: linear-gradient(135deg, #f8f9fa, #e9ecef);
    border-radius: 10px;
    border: 1px solid rgba(0,0,0,0.05);
}

.court-type-label {
    display: block;
    font-size: 15px;
    font-weight: 700;
    color: #333;
    margin-bottom: 10px;
}

.court-type-select {
    width: 100%;
    padding: 12px 15px;
    border: 1px solid #ddd;
    border-radius: 8px;
    font-size: 14px;
    background: white;
    transition: all 0.3s ease;
}

.court-type-select:focus {
    outline: none;
    border-color: #ff8c42;
    box-shadow: 0 2px 8px rgba(255, 140, 66, 0.2);
}

/* Terms and Conditions */
.terms-section {
    margin: 25px 0;
    padding: 20px;
    background: linear-gradient(135deg, #f8f9fa, #e9ecef);
    border-radius: 12px;
    border: 1px solid rgba(0,0,0,0.05);
}

.terms-title {
    font-size: 18px;
    font-weight: 700;
    color: #333;
    margin-bottom: 15px;
    text-align: center;
}

.terms-content {
    max-height: 300px;
    overflow-y: auto;
    padding: 15px;
    background: white;
    border-radius: 8px;
    border: 1px solid #e0e0e0;
    margin-bottom: 15px;
    line-height: 1.8;
    font-size: 14px;
    color: #333;
}

.terms-content p {
    margin-bottom: 12px;
}

.terms-content p:last-child {
    margin-bottom: 0;
}

.terms-content strong {
    color: #ff8c42;
}

.terms-checkbox-wrapper {
    display: flex;
    justify-content: center;
    padding: 10px 0;
}

.terms-checkbox-label {
    display: flex;
    align-items: center;
    gap: 10px;
    cursor: pointer;
    font-size: 14px;
    font-weight: 600;
    color: #333;
}

.terms-checkbox-label:has(input:disabled) {
    opacity: 0.6;
    cursor: not-allowed;
}

.terms-checkbox {
    width: 18px;
    height: 18px;
    cursor: pointer;
    accent-color: #ff8c42;
}

.required-star {
    color: #e74c3c;
    font-size: 16px;
    margin-left: 4px;
    font-weight: 700;
}

.request-btn {
    background: linear-gradient(135deg, #ff8c42, #ff7a28);
    color: white;
    border: none;
    padding: 15px 50px;
    border-radius: 10px;
    font-size: 14px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 4px 12px rgba(255, 140, 66, 0.3);
    display: block;
    margin-left: auto;
    margin-top: 20px;
}

.request-btn:hover:not(.disabled) {
    transform: translateY(-2px);
    box-shadow: 0 6px 18px rgba(255, 140, 66, 0.4);
}

.request-btn.disabled {
    opacity: 0.6;
    cursor: not-allowed;
    background: linear-gradient(135deg, #95a5a6, #7f8c8d);
}

.request-form-container {
    padding: 30px 40px;
    max-height: calc(100vh - 200px);
    overflow-y: auto;
}

.back-btn {
    background: transparent;
    border: none;
    color: #ff8c42;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    margin-bottom: 20px;
    transition: all 0.2s;
}

.back-btn:hover {
    color: #e6763a;
}

.form-title {
    font-size: 24px;
    font-weight: 700;
    color: #333;
    margin-bottom: 12px;
    text-align: center;
}

.form-sections {
    display: flex;
    flex-direction: column;
    gap: 30px;
    margin-bottom: 30px;
}

.form-section {
    background: linear-gradient(135deg, #f8f9fa, #e9ecef);
    border-radius: 12px;
    padding: 25px;
    margin-bottom: 20px;
    border: 1px solid rgba(0,0,0,0.05);
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

.section-title {
    font-size: 18px;
    font-weight: 700;
    color: #333;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
    text-shadow: 0 1px 2px rgba(0,0,0,0.05);
}

.section-title .icon {
    font-size: 20px;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 15px;
    margin-bottom: 15px;
}

.form-grid:last-child {
    margin-bottom: 0;
}

/* Event Details Grid - side by side layout */
.event-details-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
}

/* Purpose and Documents Grid - side by side layout */
.purpose-documents-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
    margin-bottom: 20px;
}

@media (max-width: 1024px) {
    .event-details-grid {
        grid-template-columns: 1fr;
    }
    
    .purpose-documents-grid {
        grid-template-columns: 1fr;
    }
}

.form-input {
    padding: 12px 15px;
    border: 1px solid #ddd;
    border-radius: 8px;
    font-size: 14px;
    background: white;
    transition: border-color 0.2s;
}

.form-input:focus {
    outline: none;
    border-color: #ff8c42;
}

.full-width {
    grid-column: 1 / -1;
}

.contact-grid {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.otp-section {
    display: grid;
    grid-template-columns: 1fr auto;
    gap: 10px;
}

.verify-btn {
    background: linear-gradient(135deg, #2bb24a, #239640);
    color: white;
    border: none;
    padding: 12px 30px;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s;
}

.verify-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(43, 178, 74, 0.4);
}

.form-textarea {
    width: 100%;
    padding: 12px 15px;
    border: 1px solid #ddd;
    border-radius: 8px;
    font-size: 14px;
    resize: vertical;
    background: white;
    margin-bottom: 15px;
    transition: border-color 0.2s;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
}

.form-textarea:focus {
    outline: none;
    border-color: #ff8c42;
}

.upload-section {
    display: grid;
    grid-template-columns: 1fr auto;
    gap: 10px;
}

.upload-btn {
    background: linear-gradient(135deg, #2bb24a, #239640);
    color: white;
    border: none;
    padding: 12px 25px;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s;
}

.upload-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(43, 178, 74, 0.4);
}

.file-input-hidden {
    display: none;
}

.uploaded-files-list {
    margin-top: 15px;
}

.uploaded-label {
    font-size: 13px;
    font-weight: 600;
    color: #2bb24a;
    margin-bottom: 10px;
}

.uploaded-file-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: white;
    padding: 10px 15px;
    border-radius: 8px;
    margin-bottom: 8px;
    border: 1px solid #e0e0e0;
}

.uploaded-file-item span {
    font-size: 13px;
    color: #555;
}

.remove-file {
    background: rgba(220, 53, 69, 0.1);
    border: 1px solid rgba(220, 53, 69, 0.3);
    color: #dc3545;
    padding: 4px 8px;
    border-radius: 4px;
    cursor: pointer;
    font-size: 12px;
    transition: all 0.2s;
}

.remove-file:hover {
    background: rgba(220, 53, 69, 0.2);
}

.submit-btn {
    width: 30%;
    background: linear-gradient(135deg, #ff8c42, #ff7a28);
    color: white;
    border: none;
    padding: 15px 10px;
    border-radius: 10px;
    font-size: 16px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.3s;
    display: block;       /* Make it block-level */
    margin-left: auto;    /* Pushes it to the right */
}


.success-container {
    padding: 60px 40px;
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 600px;
}

.success-content {
    text-align: center;
    max-width: 600px;
}

.checkmark {
    width: 120px;
    height: 120px;
    border-radius: 50%;
    background: linear-gradient(135deg, #2bb24a, #239640);
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 60px;
    font-weight: 700;
    box-shadow: 0 8px 25px rgba(43, 178, 74, 0.4);
    margin: 0 auto 30px;
}

.success-title {
    font-size: 28px;
    font-weight: 700;
    color: #333;
    margin-bottom: 10px;
}

.request-number {
    font-size: 14px;
    color: #ff8c42;
    font-weight: 700;
    margin-bottom: 30px;
}

.success-message {
    font-size: 14px;
    line-height: 1.8;
    color: #555;
    margin-bottom: 40px;
}

.success-message p {
    margin-bottom: 15px;
}

.success-message .highlight {
    color: #ff8c42;
    font-weight: 700;
}

.view-request-btn {
    background: linear-gradient(135deg, #ff8c42, #ff7a28);
    color: white;
    border: none;
    padding: 15px 50px;
    border-radius: 10px;
    font-size: 14px;
    font-weight: 700;
    cursor: pointer;
    box-shadow: 0 4px 15px rgba(255, 140, 66, 0.3);
    transition: all 0.3s;
}

.view-request-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(255, 140, 66, 0.4);
}

/* Scrollbar Styles */
.event-types::-webkit-scrollbar,
.event-info::-webkit-scrollbar,
.request-form-container::-webkit-scrollbar {
    width: 6px;
}

.event-types::-webkit-scrollbar-track,
.event-info::-webkit-scrollbar-track,
.request-form-container::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 3px;
}

.event-types::-webkit-scrollbar-thumb,
.event-info::-webkit-scrollbar-thumb,
.request-form-container::-webkit-scrollbar-thumb {
    background: #e2e2e2;
    border-radius: 3px;
}

/* Responsive Design */
@media (max-width: 1024px) {
    .main-layout {
        grid-template-columns: 280px 1fr;
        padding: 20px;
        gap: 20px;
    }

    .event-selection {
        grid-template-columns: 280px 1fr;
    }

    .form-grid {
        grid-template-columns: repeat(2, 1fr);
    }

    .request-btn {
        margin-left: auto;
        margin-right: 0;
    }
}

@media (max-width: 768px) {
    .main-layout {
        grid-template-columns: 1fr;
        gap: 20px;
        padding: 15px;
    }

    .sidebar {
        order: 2;
    }

    .event-selection {
        grid-template-columns: 1fr;
    }

    .event-types {
        border-right: none;
        border-bottom: 1px solid #e0e0e0;
        max-height: 300px;
    }

    .event-info {
        padding: 25px;
    }

    .event-title {
        font-size: 28px;
    }

    .form-grid {
        grid-template-columns: 1fr;
    }

    .upload-section {
        grid-template-columns: 1fr;
    }

    .otp-section {
        grid-template-columns: 1fr;
    }

    .request-form-container {
        padding: 20px;
    }

    .request-btn {
        width: 100%;
        margin-left: 0;
    }
}

@media (max-width: 480px) {
    .main-layout {
        padding: 10px;
    }

    .profile-card {
        padding: 15px;
    }

    .event-info {
        padding: 20px;
    }

    .event-title {
        font-size: 22px;
    }

    .event-description {
        font-size: 16px;
    }

    .requirements-section h4 {
        font-size: 20px;
    }

    .requirements-list {
        font-size: 16px;
    }

    .request-form-container {
        padding: 15px;
    }

    .form-section {
        padding: 20px;
    }

    .success-container {
        padding: 40px 20px;
    }

    .checkmark {
        width: 100px;
        height: 100px;
        font-size: 50px;
    }
}
</style>