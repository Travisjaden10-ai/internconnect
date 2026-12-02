


import { useEffect, useState } from 'react'

function Dashboard() {
  const [student, setStudent] = useState(null)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [editing, setEditing] = useState(false)
  const [saving, setSaving] = useState(false)
  const [message, setMessage] = useState('')

  const [cvFile, setCvFile] = useState(null)
  const [cvMessage, setCvMessage] = useState('')
  const [uploading, setUploading] = useState(false)

  const [unreadCount, setUnreadCount] = useState(0)

  const [formData, setFormData] = useState({
    full_name: '',
    email: '',
    registration_number: '',
    institution: '',
    degree_program: '',
    study_year: '',
    phone: '',
    location: '',
    bio: ''
  })

  // Fetch student profile
  const fetchStudentProfile = async () => {
    try {
      const response = await fetch(
        'http://localhost/internconnect/backend/api/student_profile.php',
        {
          method: 'GET',
          credentials: 'include'
        }
      )

      const result = await response.json()

      if (response.ok && result.success) {
        setStudent(result.student)

        setFormData({
          full_name: result.student.full_name || '',
          email: result.student.email || '',
          registration_number: result.student.registration_number || '',
          institution: result.student.institution || '',
          degree_program: result.student.degree_program || '',
          study_year: result.student.study_year || '',
          phone: result.student.phone || '',
          location: result.student.location || '',
          bio: result.student.bio || ''
        })

        setError('')
      } else {
        setError(result.message || 'Unable to load profile.')
      }
    } catch (err) {
      console.error(err)
      setError('Unable to connect to the server.')
    } finally {
      setLoading(false)
    }
  }

  // Fetch unread notification count
  const fetchUnreadCount = async () => {
    try {
      const response = await fetch(
        'http://localhost/internconnect/backend/api/get_unread_notification_count.php',
        {
          credentials: 'include'
        }
      )

      const data = await response.json()

      if (data.success) {
        setUnreadCount(Number(data.unread_count))
      }
    } catch (error) {
      console.error('Error fetching unread notifications:', error)
    }
  }

  useEffect(() => {
    fetchStudentProfile()
    fetchUnreadCount()

    const interval = setInterval(fetchUnreadCount, 10000)

    return () => clearInterval(interval)
  }, [])

  // Handle form input changes
  const handleChange = (e) => {
    setFormData({
      ...formData,
      [e.target.name]: e.target.value
    })
  }

  // Save profile changes
  const handleSave = async (e) => {
    e.preventDefault()
    setMessage('')

    try {
      setSaving(true)

      const response = await fetch(
        'http://localhost/internconnect/backend/api/update_student_profile.php',
        {
          method: 'POST',
          credentials: 'include',
          headers: {
            'Content-Type': 'application/json'
          },
          body: JSON.stringify(formData)
        }
      )

      const result = await response.json()

      if (response.ok && result.success) {
        setMessage('Profile updated successfully!')
        setEditing(false)
        await fetchStudentProfile()
      } else {
        setMessage(result.message || 'Unable to update profile.')
      }
    } catch (err) {
      console.error(err)
      setMessage('Unable to connect to the server.')
    } finally {
      setSaving(false)
    }
  }

  // Upload CV
  const handleCVUpload = async (e) => {
    e.preventDefault()

    if (!cvFile) {
      setCvMessage('Please select a CV first.')
      return
    }

    const data = new FormData()
    data.append('cv', cvFile)

    try {
      setUploading(true)
      setCvMessage('')

      const response = await fetch(
        'http://localhost/internconnect/backend/api/upload_cv.php',
        {
          method: 'POST',
          credentials: 'include',
          body: data
        }
      )

      const result = await response.json()

      if (response.ok && result.success) {
        setCvMessage('CV uploaded successfully!')
        setCvFile(null)
        e.target.reset()
        await fetchStudentProfile()
      } else {
        setCvMessage(result.message || 'CV upload failed.')
      }
    } catch (err) {
      console.error('CV upload error:', err)
      setCvMessage('Unable to connect to the server.')
    } finally {
      setUploading(false)
    }
  }

  // Loading screen
  if (loading) {
    return (
      <div className="dashboard-page">
        <p>Loading your dashboard...</p>
      </div>
    )
  }

  // Error screen
  if (error) {
    return (
      <div className="dashboard-page">
        <h2>Dashboard Error</h2>
        <p>{error}</p>
      </div>
    )
  }

  if (!student) return null

  return (
    <div className="dashboard-page">

      <div className="dashboard-header">
        <h1>Student Dashboard</h1>
        <p>Welcome back, {student.full_name}!</p>

        <div className="dashboard-actions">

          <button
            className="auth-btn"
            onClick={() => window.location.href = '/dashboard/student/vacancies'}
          >
            Browse Internships
          </button>

          <button
            className="auth-btn"
            onClick={() => window.location.href = '/dashboard/student/applications'}
          >
            My Applications
          </button>

          <button
            className="auth-btn"
            onClick={() => window.location.href = '/dashboard/student/notifications'}
          >
            Notifications

            {unreadCount > 0 && (
              <span style={{
                backgroundColor: 'red',
                color: 'white',
                borderRadius: '50%',
                padding: '3px 8px',
                marginLeft: '8px',
                fontSize: '12px',
                fontWeight: 'bold',
                display: 'inline-block'
              }}>
                {unreadCount}
              </span>
            )}
          </button>

        </div>

        {!editing && (
          <button
            className="auth-btn"
            onClick={() => {
              setMessage('')
              setEditing(true)
            }}
          >
            Edit Profile
          </button>
        )}
      </div>

      {message && (
        <div className="form-message">
          {message}
        </div>
      )}

      {editing ? (
        <div className="dashboard-card">
          <h2>Edit Your Profile</h2>

          <form onSubmit={handleSave}>
            <label>Full Name</label>
            <input
              name="full_name"
              value={formData.full_name}
              onChange={handleChange}
              required
            />

            <label>Email Address</label>
            <input
              type="email"
              name="email"
              value={formData.email}
              onChange={handleChange}
              required
            />

            <label>Registration Number</label>
            <input
              name="registration_number"
              value={formData.registration_number}
              onChange={handleChange}
            />

            <label>University</label>
            <input
              name="institution"
              value={formData.institution}
              onChange={handleChange}
            />

            <label>Programme</label>
            <input
              name="degree_program"
              value={formData.degree_program}
              onChange={handleChange}
            />

            <label>Study Year</label>
            <input
              type="number"
              name="study_year"
              min="1"
              max="10"
              value={formData.study_year}
              onChange={handleChange}
            />

            <label>Phone Number</label>
            <input
              name="phone"
              value={formData.phone}
              onChange={handleChange}
            />

            <label>Location</label>
            <input
              name="location"
              value={formData.location}
              onChange={handleChange}
            />

            <label>Biography</label>
            <textarea
              name="bio"
              value={formData.bio}
              onChange={handleChange}
              rows="4"
            />

            <button
              type="submit"
              className="auth-btn"
              disabled={saving}
            >
              {saving ? 'Saving...' : 'Save Changes'}
            </button>

            <button
              type="button"
              className="auth-btn"
              onClick={() => {
                setEditing(false)
                setMessage('')
              }}
              disabled={saving}
            >
              Cancel
            </button>
          </form>
        </div>
      ) : (
        <div className="dashboard-grid">

          <div className="dashboard-card">
            <h3>Personal Information</h3>
            <p><strong>Full Name:</strong> {student.full_name}</p>
            <p><strong>Email:</strong> {student.email}</p>
            <p><strong>Phone:</strong> {student.phone || 'Not provided'}</p>
            <p>
              <strong>Registration Number:</strong>{' '}
              {student.registration_number || 'Not provided'}
            </p>
          </div>

          <div className="dashboard-card">
            <h3>Academic Information</h3>
            <p>
              <strong>University:</strong>{' '}
              {student.institution || 'Not provided'}
            </p>
            <p>
              <strong>Programme:</strong>{' '}
              {student.degree_program || 'Not provided'}
            </p>
            <p>
              <strong>Study Year:</strong>{' '}
              {student.study_year || 'Not provided'}
            </p>
            <p>
              <strong>Location:</strong>{' '}
              {student.location || 'Not provided'}
            </p>
          </div>

          <div className="dashboard-card">
            <h3>About Me</h3>
            <p>
              {student.bio || 'You have not added a biography yet.'}
            </p>
          </div>

          <div className="dashboard-card">
            <h3>My CV</h3>

            {student.cv_path ? (
              <p>✓ You have uploaded your CV.</p>
            ) : (
              <p>You have not uploaded your CV yet.</p>
            )}

            {student.cv_path && (
              <p>
                <a
                  href={`http://localhost/internconnect/backend/${student.cv_path}`}
                  target="_blank"
                  rel="noopener noreferrer"
                >
                  View uploaded CV
                </a>
              </p>
            )}

            <form onSubmit={handleCVUpload}>
              <label>Select your CV (PDF, DOC or DOCX)</label>

              <input
                type="file"
                accept=".pdf,.doc,.docx"
                onChange={(e) => {
                  setCvFile(e.target.files[0] || null)
                  setCvMessage('')
                }}
              />

              <button
                type="submit"
                className="auth-btn"
                disabled={uploading || !cvFile}
              >
                {uploading ? 'Uploading...' : 'Upload CV'}
              </button>
            </form>

            {cvMessage && (
              <p>{cvMessage}</p>
            )}

            <small>Maximum file size: 5 MB</small>
          </div>

        </div>
      )}
    </div>
  )
}

export default Dashboard
