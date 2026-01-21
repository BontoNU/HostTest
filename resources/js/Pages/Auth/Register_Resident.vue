<template>
  <Head>
    <title>Resident Registration Form</title>
  </Head>

  <!-- Privacy Modal -->
  <div v-if="showPrivacy" class="modal-backdrop">
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="privacyTitle">
      <h2 id="privacyTitle" class="privacy-title">⚠️ Privacy Notice</h2>
      <p class="justified-text">
       Thank you for registering! Your privacy is important to us. This platform collects personal information such as your name, contact details, and address when you request barangay documents or use our community interaction features. We may also gather non-personal data like device and browser information to improve the system's performance and security.
      </p>
      <p class="justified-text">
        All information collected is used only to process your requests, verify your identity, enable communication with barangay officials, and improve our services. We ensure that your data is stored securely and protected against unauthorized access. While we take appropriate security measures, please note that no system can guarantee absolute security.
        We do not sell or share your personal data with third parties, except with authorized barangay personnel or government agencies when required by law. As a user, you have the right to access, correct, or delete your personal information, or to withdraw your consent at any time by contacting us at ikonek176b@dev.ph
        Our website uses cookies to improve user experience.
      </p>
      <p class="justified-text">
        By using iKonek176B, you agree to the terms of this Privacy Policy.
For any concerns, contact us at ikonek176b@dev.ph, +639193076338, or visit the Barangay 176B office.
      </p>
      <div class="modal-actions">
        <button class="btn-primary" @click="closePrivacy">I Understand</button>
      </div>
    </div>
  </div>

  <div class="page-container">
    <!-- Left side form -->
    <div class="left-side">
      <!-- Logo -->
      <div class="logo-section">
        <img src="assets/LOGO.png" alt="Logo" class="logo-icon" />
      </div>

      <div class="form-title">
        <h1>Registration Form - Resident</h1>
      </div>

      <form @submit.prevent="submit" class="registration-form" enctype="multipart/form-data">
        <!-- Top Row: Personal Information and Contact Information -->
        <div class="form-columns">
          <!-- Left Column: Personal Information -->
          <div class="form-column">
            <div class="form-section">
              <h3 class="section-title">
                👤 Personal Information
              </h3>
              
              <div class="form-group">
                <input v-model="form.last_name" placeholder="Last Name*"  class="form-input" required />
              </div>

              <div class="form-row">
                <div class="form-group half">
                  <input v-model="form.first_name" placeholder="First Name*" class="form-input" required />
                </div>
                
                <div class="form-group half">
                  <input v-model="form.middle_name" placeholder="Middle Name" class="form-input" />
                </div>
              </div>

              <div class="form-row">
                <div class="form-group half">
                  <select v-model="form.suffix" class="form-input">
                    <option value="">Suffix</option>
                    <option value="Jr">Jr.</option>
                    <option value="Sr">Sr.</option>
                    <option value="III">III</option>
                  </select>
                </div>

                <div class="form-group half">
                  <div class="input-with-icon">
                    📅
                    <!-- REPLACED: single date input with month/day/year split -->
                    <div class="birthdate-split" style="display:flex;gap:6px;align-items:center;">
                      <select v-model="birth_month" class="form-input" required @change="onMonthOrYearChange">
                        <option value="">Month</option>
                        <option v-for="(m, idx) in months" :key="idx" :value="idx+1">{{ m }}</option>
                      </select>

                      <select v-model.number="birth_day" class="form-input" required>
                        <option value="">Day</option>
                        <option v-for="d in daysInSelectedMonth" :key="d" :value="d">{{ d }}</option>
                      </select>

                      <select v-model.number="birth_year" class="form-input" required @change="onMonthOrYearChange">
                        <option value="">Year</option>
                        <option v-for="y in years" :key="y" :value="y">{{ y }}</option>
                      </select>
                    </div>
                  </div>
                </div>
              </div>

              <div class="form-row">
                <div class="form-group half">
                  <select v-model="form.sex" class="form-input" required>
                    <option value="">Sex*</option>
                    <option value="Male">Male</option>
                    <option value="Female">Female</option>
                  </select>
                </div>

                <div class="form-group half">
                  <select v-model="form.civil_status" class="form-input" required>
                    <option value="">Civil Status*</option>
                    <option value="Single">Single</option>
                    <option value="Married">Married</option>
                    <option value="Widowed">Widowed</option>
                  </select>
                </div>
              </div>

              <!-- NEW: Additional Personal Info fields -->
              <div class="form-row" style="margin-top:8px;">
                <div class="form-group half">
                  <!-- place_of_birth bound to form.place_of_birth -->
                  <input v-model="form.place_of_birth" placeholder="Place of Birth*" class="form-input" />
                </div>

                <div class="form-group half">
                  <!-- religion bound to form.religion -->
                  <input v-model="form.religion" placeholder="Religion*" class="form-input" />
                </div>
              </div>

              <div class="form-row">
                <div class="form-group half">
                  <!-- nationality bound to form.nationality -->
                  <input v-model="form.nationality" placeholder="Nationality*" class="form-input" />
                </div>

                <div class="form-group half">
                  <!-- occupation bound to form.occupation -->
                  <input v-model="form.occupation" placeholder="Occupation*" class="form-input" />
                </div>
              </div>

              <div class="form-row">
                <div class="form-group half">
                  <select v-model="form.pwd" class="form-input">
                    <option value="">PWD?*</option>
                    <option value="No">No</option>
                    <option value="Yes">Yes</option>
                  </select>
                </div>

                <div class="form-group half">
                  <select v-model="form.solo_parent" class="form-input">
                    <option value="">Solo Parent?*</option>
                    <option value="No">No</option>
                    <option value="Yes">Yes</option>
                  </select>
                </div>
              </div>

              <div class="form-group" style="margin-top:8px;">
                <input type="email" v-model="form.email" placeholder="Email Address*" class="form-input" />
              </div>
              <!-- END NEW fields -->

            </div>
          </div>

          <!-- Right Column: Contact Information -->
          <div class="form-column">
            <div class="form-section">
              <h3 class="section-title">
                👥 Contact Information
              </h3>
              
              <div class="form-group">
                <div class="phone-input">
                  <span class="country-code">+63</span>
                  <input v-model="form.contact_number" placeholder="Primary Number*" maxlength="10" class="form-input" required />
                </div>
                <div v-if="form.errors.contact_number" class="error-message">
                  {{ form.errors.contact_number }}
                </div>
              </div>

              <div class="form-group">
                <div class="phone-input">
                  <span class="country-code">+63</span>
                  <input v-model="form.secondary_contact_number" placeholder="Secondary Number" maxlength="10" class="form-input" />
                </div>
              </div>

              <div class="form-group">
                <input placeholder="Enter OTP Code (Primary Number)*" class="form-input" />
                <button type="button" class="resend-btn">SEND</button>
              </div>

              <!-- Password Section -->
              <h3 class="section-title" style="margin-top: 25px;">
                🔒 Account Security
              </h3>
              
              <div class="form-group">
                <input type="password" v-model="form.password" @input="clearError('password'); validateMatch()" placeholder="Enter password" class="form-input" required />
                <small class="helper-text">Minimum 6 characters.</small>
                <div class="error-message" v-if="localErrors.password">{{ localErrors.password }}</div>
                <div class="error-message" v-else-if="form.errors.password">{{ form.errors.password }}</div>
              </div>

              <div class="form-group">
                <input type="password" v-model="confirmPassword" @input="clearError('confirmPassword'); validateMatch()" placeholder="Confirm password" class="form-input" required />
                <div class="error-message" v-if="localErrors.confirmPassword">{{ localErrors.confirmPassword }}</div>
              </div>
            </div>
          </div>
        </div>

        <!-- Full Width: Address Information (SPLIT INTO FIELDS) -->
        <div class="form-section full-width">
          <h3 class="section-title">
            📍 Address Information
          </h3>
          
          <!-- house_number & street -->
          <div class="form-row">
            <div class="form-group half">
              <input v-model="form.house_number" placeholder="House / Unit / Building No.*" class="form-input" />
            </div>

            <div class="form-group half">
              <input v-model="form.street" placeholder="Street*" class="form-input" />
            </div>
          </div>

          <!-- city/municipality & barangay -->
          <div class="form-row" style="margin-top:8px;">
            <div class="form-group half">
              <input v-model="form.city" placeholder="City / Municipality*" class="form-input" />
            </div>

            <div class="form-row" style="margin-top:8px;">
              <div class="form-group half">
                <input v-model="form.province" placeholder="Province / Region*" class="form-input" />
              </div>
            </div>
 
          </div>

          <!-- Original 3-column row kept exactly as before (barangay, phase, package) -->
          <div class="form-row" style="margin-top:8px;">
            <div class="form-group third">
              <input v-model="form.barangay" placeholder="Barangay*" class="form-input" />
            </div>

            <div class="form-group third">
              <select v-model="form.phase" class="form-input" required>
                <option value="">Phase</option>
                <option value="Phase 2">2</option>
                <option value="Phase 5">5</option>
              </select>
            </div>

            <div class="form-group third">
              <select v-model="form.package" class="form-input" required>
                <option value="">Package</option>
                <option value="1">1</option>
                <option value="2">2</option>
                <option value="3">3</option>
              </select>
            </div>
          </div>
        </div>

        <!-- Full Width: Proof of Residency -->
        <div class="form-section full-width">
          <h3 class="section-title">📁 Supporting Documents</h3>

          <div class="form-row" style="align-items:center;">
            <div class="form-group flex-grow">
              <select v-model="form.proof_of_residency" class="form-input" required>
                <option value="">Type of Identification/Document*</option>
                <option>Government-Issued IDs</option>
                <option>Utility Bill</option>
                <option>Barangay and Local Documents</option>
              </select>
            </div>

            <!-- IMPORTANT: button must be type="button" to avoid submitting the form -->
            <div class="form-group">
              <button type="button" class="upload-btn" @click="uploadId">
                UPLOAD
              </button>
            </div>
          </div>

          <!-- Hidden file input. NOTE ref name matches the script variable proofInputRef -->
          <input
            ref="proofInputRef"
            type="file"
            accept="image/*"
            style="display:none"
            @change="handleFileChange"
          />

          <!-- Preview area -->
          <div v-if="previewUrl" class="form-row" style="margin-top:10px;align-items:center;">
            <div class="form-group">
              <img :src="previewUrl" alt="Preview" style="max-width:120px;max-height:120px;border-radius:8px;object-fit:cover" />
            </div>
            <div class="form-group">
              <div>{{ selectedFileName }}</div>
              <button type="button" class="remove-btn" @click="removeFile">Remove</button>
            </div>
          </div>

          <div v-if="form.errors.proof" class="error-message">{{ form.errors.proof }}</div>
        </div>

        <!-- Action Buttons -->
        <div class="form-actions">
          <Link :href="route('login')" class="back-btn">
            BACK TO LOGIN
          </Link>
          <button class="register-btn" :disabled="form.processing || !canSubmit" type="submit">
            REGISTER
          </button>
        </div>

        <!-- Disclaimer -->
        <div class="disclaimer">
          <span class="disclaimer-icon">⚠️</span>
          <div class="disclaimer-content">
            <strong>Disclaimer</strong><br>
            Your registration request is subject for approval. Check your messages regularly for an update.
          </div>
        </div>
      </form>
    </div>

    <!-- Right side for background/illustrations -->
    <div class="right-side">
      <!-- This space is for your background image/3D character -->
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed, watch, onMounted, onBeforeUnmount } from 'vue'
import { Link, Head, useForm } from '@inertiajs/vue3'

// showPrivacy defaults to true so modal is visible on page load
const showPrivacy = ref(true)
function closePrivacy() { showPrivacy.value = false }

// prevent background scrolling while modal is open  
watch(showPrivacy, (val) => {
  document.body.style.overflow = val ? 'hidden' : ''
})

// cleanup in case component unmounts
onBeforeUnmount(() => { document.body.style.overflow = '' })

// NOTE: keys below are aligned to database columns where applicable
const form = useForm({
  last_name: '',
  first_name: '',
  middle_name: '',
  suffix: '',
  birthdate: '',
  sex: '',
  civil_status: '',
  contact_number: '',
  secondary_contact_number: '',
  password: '',
  address: '',
  house_number: '',
  street: '',
  city: 'Caloocan City',
  province: 'Metro Manila',
  barangay: 'Barangay 176B',
  fk_role_id: '1',
  phase: '',
  package: '',
  proof_of_residency: '',
  proof: null,
  // personal info fields - included so they are posted
  place_of_birth: '',
  religion: '',
  nationality: '',
  occupation: '',
  pwd: '',
  solo_parent: '',
  email: '',
})

const confirmPassword = ref('')
const localErrors = reactive({ password: null, confirmPassword: null })

const passwordsMatch = computed(() => form.password === confirmPassword.value)
const canSubmit = computed(() => form.password.length >= 6 && confirmPassword.value.length >= 6 && passwordsMatch.value)

// ---------- Birthdate split fields & helpers ----------
const months = [
  'January','February','March','April','May','June','July','August','September','October','November','December'
]

// default years: from current year down to currentYear - 100
const currentYear = new Date().getFullYear()
const years = Array.from({length: 101}, (_, i) => currentYear - i)

// reactive split values (numbers for month & day & year where appropriate)
const birth_month = ref('') // 1-12
const birth_day = ref('')   // 1-31
const birth_year = ref('')  // full year (e.g., 1980)

// compute days available based on month/year (handles leap year)
function daysInMonthCount(y, m) {
  if (!y || !m) return 31
  // JS months are 0-indexed
  return new Date(y, m, 0).getDate()
}

const daysInSelectedMonth = computed(() => {
  const y = Number(birth_year.value)
  const m = Number(birth_month.value)
  const count = daysInMonthCount(y || currentYear, m || 1)
  return Array.from({length: count}, (_, i) => i + 1)
})

// Ensure day stays valid when month/year changes
function onMonthOrYearChange() {
  const max = daysInMonthCount(Number(birth_year.value) || currentYear, Number(birth_month.value) || 1)
  if (birth_day.value && Number(birth_day.value) > max) {
    birth_day.value = max
  }
}

// Parse form.birthdate (expects 'YYYY-MM-DD') into split fields
function splitBirthdate() {
  const v = form.birthdate
  if (!v) {
    birth_month.value = ''
    birth_day.value = ''
    birth_year.value = ''
    return
  }
  // Accept ISO YYYY-MM-DD
  const parts = ('' + v).split('-')
  if (parts.length >= 3) {
    birth_year.value = Number(parts[0]) || ''
    birth_month.value = Number(parts[1]) || ''
    birth_day.value = Number(parts[2]) || ''
    // ensure day is valid for month/year
    onMonthOrYearChange()
  } else {
    // fallback: try Date parsing
    const d = new Date(v)
    if (!isNaN(d.getTime())) {
      birth_year.value = d.getFullYear()
      birth_month.value = d.getMonth() + 1
      birth_day.value = d.getDate()
    } else {
      birth_month.value = ''
      birth_day.value = ''
      birth_year.value = ''
    }
  }
}

// Merge split fields back into form.birthdate as YYYY-MM-DD
function pad(num) {
  return num.toString().padStart(2, '0')
}
function mergeBirthdate() {
  // if any part missing, clear form.birthdate so server can validate requiredness
  if (!birth_year.value || !birth_month.value || !birth_day.value) {
    form.birthdate = ''
    return
  }
  const y = Number(birth_year.value)
  const m = Number(birth_month.value)
  const d = Number(birth_day.value)
  // ensure day <= daysInMonth
  const max = daysInMonthCount(y, m)
  const safeDay = Math.min(d, max)
  form.birthdate = `${y}-${pad(m)}-${pad(safeDay)}`
}

// watch form.birthdate so server-provided value populates split fields
watch(() => form.birthdate, () => {
  splitBirthdate()
})

// call on mount to populate if server provided birthdate
onMounted(() => {
  showPrivacy.value = true
  splitBirthdate()
})

function clearError(field) {
  if (field === 'password') {
    localErrors.password = null
    if (form.clearErrors) form.clearErrors('password')
  } else if (field === 'confirmPassword') {
    localErrors.confirmPassword = null
  }
}

function validateMatch() {
  localErrors.confirmPassword = null
  if (!confirmPassword.value) {
    localErrors.confirmPassword = 'Please confirm your password.'
    return
  }
  if (!passwordsMatch.value) localErrors.confirmPassword = 'Passwords do not match.'
}

function uploadId() {
  // open the hidden file input
  if (proofInputRef.value) proofInputRef.value.click()
}

const proofInputRef = ref(null)
const previewUrl = ref(null)
const selectedFileName = ref('')

// handle file selection and attach File object to Inertia form
function handleFileChange(e) {
  const files = e.target.files || e.dataTransfer?.files
  if (!files || files.length === 0) {
    form.proof = null
    previewUrl.value = null
    selectedFileName.value = ''
    return
  }
  const file = files[0]
  // simple client-side type/size checks (optional)
  if (!file.type.startsWith('image/')) {
    form.errors.proof = 'Selected file must be an image.'
    form.proof = null
    return
  }
  // limit to 5MB client-side (server will also validate)
  if (file.size > 5 * 1024 * 1024) {
    form.errors.proof = 'Image size must be 5MB or less.'
    form.proof = null
    return
  }

  form.proof = file
  selectedFileName.value = file.name

  // release previous object URL
  if (previewUrl.value) URL.revokeObjectURL(previewUrl.value)
  previewUrl.value = URL.createObjectURL(file)
  
  console.log('[DEBUG:file-change] Accepted file:', {
    name: file.name,
    type: file.type,
    size_bytes: file.size,
  });
}

// remove file selection
function removeFile() {
  form.proof = null
  if (proofInputRef.value) {
    proofInputRef.value.value = ''
  }
  if (previewUrl.value) {
    URL.revokeObjectURL(previewUrl.value)
    previewUrl.value = null
  }
  selectedFileName.value = ''
}

// merge the split address fields into form.address before posting
function mergeAddressFields() {
  // prefer explicit form.barangay if provided
  const barangayToUse = (form.barangay && form.barangay.toString().trim()) ? form.barangay.toString().trim() : ''
  const parts = [
    form.house_number && form.house_number.toString().trim() ? form.house_number.toString().trim() : '',
    form.street && form.street.toString().trim() ? form.street.toString().trim() : '',
    barangayToUse,
    form.city && form.city.toString().trim() ? form.city.toString().trim() : '',
    form.province && form.province.toString().trim() ? form.province.toString().trim() : ''
  ].filter(Boolean)
  form.address = parts.join(', ')
}

function submit() {
  localErrors.password = null
  localErrors.confirmPassword = null

  if (form.password.length < 6) localErrors.password = 'Password must be at least 6 characters.'
  if (!confirmPassword.value) localErrors.confirmPassword = 'Please confirm your password.'
  else if (!passwordsMatch.value) localErrors.confirmPassword = 'Passwords do not match.'

  if (localErrors.password || localErrors.confirmPassword) return

  // MERGE birthdate fields into form.birthdate BEFORE posting
  mergeBirthdate()

  // MERGE address fields here (IMPORTANT: done immediately before posting)
  mergeAddressFields()

  console.log('[DEBUG:submit] Sending form payload:', {
    ...form.data(),
    proof: form.proof ? {
      name: form.proof.name,
      type: form.proof.type,
      size: form.proof.size,
    } : 'NO FILE',
    birthdate: form.birthdate,
    address: form.address,
  });

  form.post(route('register_resident.store'), {
    // force multipart/form-data so files are uploaded reliably
    forceFormData: true,

    onStart: () => {
      console.log('starting request (with file if present)');
      console.log('[DEBUG:inertia] Request started (forceFormData ON)');
    },
    onProgress: (progressEvent) => {
      if (progressEvent && progressEvent.percentage) {
        console.log('upload progress', progressEvent.percentage);
      }
    },
    onError: (errors) => {
      // show server validation errors in console for debugging
      console.log('server validation errors', errors);
      console.log('[DEBUG:inertia] SERVER VALIDATION ERRORS:', errors);
      if (errors.proof) {
        console.log('[DEBUG:inertia] File upload error received from server:', errors.proof);
      }
      // Reset sensitive fields on server validation error
      form.reset('password')
      confirmPassword.value = ''
    },
    onSuccess: (page) => {
      console.log('[DEBUG:inertia] SUCCESS — Server accepted all data.');
      confirmPassword.value = ''
      localErrors.password = null
      localErrors.confirmPassword = null
      window.alert('your request is successful and wait for 1 - 3 working days for approval to be sent via SMS')
    },
    onFinish: () => {
      console.log('request finished');
      console.log('[DEBUG:inertia] Request finished.');
    }
  })
}

// optional: ensure modal shows on first mount (helps if server-side rendered state differs)
onMounted(() => {
  showPrivacy.value = true
})
</script>

<style scoped>
/* Reset and prevent scrolling */
html, body {
  height: 100%;
  margin: 0;
  padding: 0;
  overflow: hidden;
}

* {
  box-sizing: border-box;
}

/* Main page container - fixed and unscrollable */
.page-container {
  width: 100vw;
  height: 100vh;
  display: flex;
  justify-content: center;
  align-items: center;
  position: fixed;
  top: 0;
  left: 0;
  background-image: url('assets/BACKGROUND IMAGE REG1.png');
  background-size: cover;
  background-position: center;
  background-repeat: no-repeat;
  overflow: hidden;
}

/* LEFT SIDE - Registration Form - Made Wider */
.left-side {
  width: 900px;
  max-height: 90vh;
  background: white;
  padding: 20px 40px;
  overflow-y: auto;
  border-radius: 8px;
  box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

/* RIGHT SIDE - Background/Illustration Space */
.right-side {
  display: none;
}

/* Logo Section */
.logo-section {
  display: flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 15px;
}

.logo-icon {
  width:250px;
  height: 80px;
}

/* Form Title */
.form-title {
  text-align: center;
  margin-bottom: 30px;
}

.form-title h1 {
  font-size: 28px;
  font-weight: 700;
  color: #333;
  margin: 0;
}

/* Form Layout */
.registration-form {
  width: 100%;
  max-width: 1200px;
  margin: 0 auto;
}

.form-columns {
  display: flex;
  gap: 40px;
  margin-bottom: 20px;
}

.form-column {
  flex: 1;
}

.form-section {
  background: transparent;
}

.form-section.full-width {
  width: 100%;
  margin-bottom: 20px;
}

.section-title {
  font-size: 16px;
  font-weight: 600;
  color: #ff8c42;
  margin-bottom: 15px;
  display: flex;
  align-items: center;
  gap: 8px;
}

/* Form Groups and Rows */
.form-group {
  margin-bottom: 12px;
  position: relative;
}

.form-group.half {
  flex: 1;
}

.form-group.third {
  flex: 1;
}

.form-group.flex-grow {
  flex-grow: 1;
}

.form-row {
  display: flex;
  gap: 15px;
}

/* Input Styles */
.form-input {
  width: 100%;
  padding: 12px 15px;
  border: 1px solid #ddd;
  border-radius: 4px;
  font-size: 14px;
  color: #333;
  outline: none;
  background: white;
}

.form-input.disabled {
  background: #f8f8f8;
  color: #666;
}

.form-input::placeholder {
  color: #999;
}

.form-input:focus {
  border-color: #ff8c42;
}

/* Phone Input */
.phone-input {
  display: flex;
  border: 1px solid #ddd;
  border-radius: 4px;
  overflow: hidden;
}

.country-code {
  padding: 12px 15px;
  background: #f8f8f8;
  color: #333;
  font-weight: 500;
  border-right: 1px solid #ddd;
}

.phone-input .form-input {
  border: none;
  border-radius: 0;
  flex: 1;
}

/* Input with Icon */
.input-with-icon {
  display: flex;
  align-items: center;
  border: 1px solid #ddd;
  border-radius: 4px;
  padding-left: 12px;
  gap: 8px;
}

.input-with-icon .form-input {
  border: none;
  padding-left: 0;
}

/* Buttons */
.resend-btn {
  position: absolute;
  right: 8px;
  top: 50%;
  transform: translateY(-50%);
  background: #4CAF50;
  color: white;
  border: none;
  padding: 6px 12px;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
  border-radius: 3px;
}

.upload-btn {
  background: #4CAF50;
  color: white;
  border: none;
  padding: 12px 24px;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
  border-radius: 4px;
  white-space: nowrap;
}

.upload-btn:hover {
  background: #45a049;
}

/* Helper Text and Errors */
.helper-text {
  display: block;
  color: #666;
  font-size: 12px;
  margin-top: 3px;
}

.error-message {
  color: #e74c3c;
  font-size: 12px;
  margin-top: 4px;
}

/* Form Actions */
.form-actions {
  display: flex;
  gap: 15px;
  margin: 30px 0;
}

.back-btn {
  flex: 1;
  padding: 14px;
  text-decoration: none;
  font-size: 14px;
  font-weight: 700;
  text-align: center;
  text-transform: uppercase;
  letter-spacing: 0.3px;
  color: #4CAF50;
  background: white;
  border: 2px solid #4CAF50;
  border-radius: 4px;
}

.back-btn:hover {
  background: #4CAF50;
  color: white;
}

.register-btn {
  flex: 1;
  background: #ff8c42;
  color: white;
  border: none;
  padding: 14px;
  font-size: 14px;
  font-weight: 700;
  cursor: pointer;
  text-transform: uppercase;
  letter-spacing: 0.3px;
  border-radius: 4px;
}

.register-btn:hover:not(:disabled) {
  background: #e6763a;
}

.register-btn:disabled {
  opacity: 0.7;
  cursor: not-allowed;
}

/* Disclaimer */
.disclaimer {
  background: #fff3cd;
  border: 1px solid #ffeaa7;
  padding: 15px;
  font-size: 13px;
  color: #856404;
  display: flex;
  align-items: flex-start;
  gap: 12px;
  margin-top: 20px;
  border-radius: 4px;
}

.disclaimer-icon {
  font-size: 18px;
  margin-top: 2px;
}

.disclaimer-content {
  flex: 1;
  line-height: 1.4;
}

/* Modal styles */
.modal-backdrop {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(0,0,0,0.6);
  display: flex;
  justify-content: center;
  align-items: center;
  z-index: 1000;
}

.modal {
  background: #fff;
  padding: 30px;
  border-radius: 8px;
  max-width: 700px;
  width: 95%;
  box-shadow: 0 2px 12px rgba(0,0,0,0.25);
  max-height: 80vh;
  overflow-y: auto;
}

.privacy-title {
  margin-top: 0;
  color: #ff8c42;
  font-size: 24px;
  font-weight: 700;
  display: flex;
  align-items: center;
  gap: 10px;
}

.modal h2 {
  margin-top: 0;
  color: #ff8c42;
}

.modal p {
  margin: 15px 0;
  color: #374151;
  line-height: 1.6;
}

.justified-text {
  text-align: justify;
}

.modal-actions {
  text-align: right;
  margin-top: 16px;
}

.btn-primary {
  background: #ff8c42;
  color: #fff;
  padding: 10px 18px;
  border: none;
  border-radius: 6px;
  cursor: pointer;
}

/* Mobile Responsive */
@media (max-width: 1200px) {
  .left-side {
    width: 95vw;
    padding: 20px;
  }
  
  .right-side {
    display: none;
  }
  
  .form-columns {
    flex-direction: column;
    gap: 20px;
  }
  
  .form-row {
    flex-direction: column;
    gap: 10px;
  }
  
  .form-actions {
    flex-direction: column;
  }
}
</style>