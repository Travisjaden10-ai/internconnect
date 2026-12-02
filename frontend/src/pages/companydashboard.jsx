

import { Link } from "react-router-dom";
import { useEffect, useState } from 'react'

function CompanyDashboard() {
  const [company, setCompany] = useState(null)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [editing, setEditing] = useState(false)
  const [saving, setSaving] = useState(false)
  const [message, setMessage] = useState('')

  const [statistics, setStatistics] = useState({
    total_vacancies: 0,
    open_vacancies: 0,
    total_applications: 0,
    pending_applications: 0,
    accepted_applications: 0,
    rejected_applications: 0
  })

  const [statisticsLoading, setStatisticsLoading] = useState(true)

  const [formData, setFormData] = useState({
    full_name: '',
    email: '',
    company_name: '',
    industry: '',
    description: '',
    website: '',
    location: '',
    contact_phone: ''
  })

  // Fetch company profile
  const fetchCompanyProfile = async () => {
    try {
      const response = await fetch(
        'http://localhost/internconnect/backend/api/company_profile.php',
        {
          method: 'GET',
          credentials: 'include'
        }
      )

      const result = await response.json()

      if (response.ok && result.success) {
        setCompany(result.company)

        setFormData({
          full_name: result.company.full_name || '',
          email: result.company.email || '',
          company_name: result.company.company_name || '',
          industry: result.company.industry || '',
          description: result.company.description || '',
          website: result.company.website || '',
          location: result.company.location || '',
          contact_phone: result.company.contact_phone || ''
        })

        setError('')
      } else {
        setError(result.message || 'Unable to load company profile.')
      }
    } catch (err) {
      console.error(err)
      setError('Unable to connect to the server.')
    } finally {
      setLoading(false)
    }
  }

  // Fetch company statistics
  const fetchCompanyStatistics = async () => {
    try {
      const response = await fetch(
        'http://localhost/internconnect/backend/api/get_company_statistics.php',
        {
          method: 'GET',
          credentials: 'include'
        }
      )

      const result = await response.json()

      if (response.ok && result.success) {
        setStatistics(result.statistics)
      }
    } catch (err) {
      console.error('Error fetching company statistics:', err)
    } finally {
      setStatisticsLoading(false)
    }
  }

  useEffect(() => {
    fetchCompanyProfile()
    fetchCompanyStatistics()
  }, [])

  // Handle input changes
  const handleChange = (e) => {
    setFormData({
      ...formData,
      [e.target.name]: e.target.value
    })
  }

  // Save company profile
  const handleSave = async (e) => {
    e.preventDefault()
    setMessage('')

    try {
      setSaving(true)

      const response = await fetch(
        'http://localhost/internconnect/backend/api/update_company_profile.php',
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
        setMessage('Company profile updated successfully!')
        setEditing(false)
        await fetchCompanyProfile()
      } else {
        setMessage(result.message || 'Unable to update company profile.')
      }
    } catch (err) {
      console.error(err)
      setMessage('Unable to connect to the server.')
    } finally {
      setSaving(false)
    }
  }

  // Loading screen
  if (loading) {
    return (
      <div className="dashboard-page">
        <p>Loading company dashboard...</p>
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

  if (!company) return null

  return (
    <div className="dashboard-page">

      <div className="dashboard-header">
        <h1>Company Dashboard</h1>

        <p>
          Welcome, {company.company_name || company.full_name}!
        </p>

        <Link
          to="/dashboard/company/post-vacancy"
          className="post-vacancy-btn"
        >
          + Post a Vacancy
        </Link>

        <Link
          to="/dashboard/company/vacancies"
          className="post-vacancy-btn"
        >
          Manage My Vacancies
        </Link>

        <Link
          to="/dashboard/company/applications"
          className="post-vacancy-btn"
        >
          View Applications
        </Link>

        {!editing && (
          <button
            className="auth-btn"
            onClick={() => {
              setMessage('')
              setEditing(true)
            }}
          >
            Edit Company Profile
          </button>
        )}
      </div>

      {/* Company Statistics */}
      <div className="dashboard-card" style={{ marginTop: '25px' }}>
        <h2>Company Statistics</h2>

        {statisticsLoading ? (
          <p>Loading statistics...</p>
        ) : (
          <div className="dashboard-grid">

            <div className="dashboard-card">
              <h3>Total Vacancies</h3>
              <h2>{Number(statistics.total_vacancies)}</h2>
            </div>

            <div className="dashboard-card">
              <h3>Open Vacancies</h3>
              <h2 style={{ color: 'green' }}>
                {Number(statistics.open_vacancies)}
              </h2>
            </div>

            <div className="dashboard-card">
              <h3>Total Applications</h3>
              <h2>{Number(statistics.total_applications)}</h2>
            </div>

            <div className="dashboard-card">
              <h3>Pending Applications</h3>
              <h2 style={{ color: '#d97706' }}>
                {Number(statistics.pending_applications)}
              </h2>
            </div>

            <div className="dashboard-card">
              <h3>Accepted Applications</h3>
              <h2 style={{ color: 'green' }}>
                {Number(statistics.accepted_applications)}
              </h2>
            </div>

            <div className="dashboard-card">
              <h3>Rejected Applications</h3>
              <h2 style={{ color: 'red' }}>
                {Number(statistics.rejected_applications)}
              </h2>
            </div>

          </div>
        )}
      </div>

      {message && (
        <div className="form-message">
          {message}
        </div>
      )}

      {editing ? (

        <div className="dashboard-card">
          <h2>Edit Company Profile</h2>

          <form onSubmit={handleSave}>

            <label>Contact Person Name</label>
            <input
              type="text"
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

            <label>Company Name</label>
            <input
              type="text"
              name="company_name"
              value={formData.company_name}
              onChange={handleChange}
              required
            />

            <label>Industry</label>
            <input
              type="text"
              name="industry"
              value={formData.industry}
              onChange={handleChange}
            />

            <label>Company Description</label>
            <textarea
              name="description"
              value={formData.description}
              onChange={handleChange}
              rows="4"
            />

            <label>Website</label>
            <input
              type="url"
              name="website"
              value={formData.website}
              onChange={handleChange}
              placeholder="https://example.com"
            />

            <label>Location</label>
            <input
              type="text"
              name="location"
              value={formData.location}
              onChange={handleChange}
            />

            <label>Contact Phone</label>
            <input
              type="text"
              name="contact_phone"
              value={formData.contact_phone}
              onChange={handleChange}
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
                setFormData({
                  full_name: company.full_name || '',
                  email: company.email || '',
                  company_name: company.company_name || '',
                  industry: company.industry || '',
                  description: company.description || '',
                  website: company.website || '',
                  location: company.location || '',
                  contact_phone: company.contact_phone || ''
                })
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
            <h3>Company Information</h3>
            <p>
              <strong>Company Name:</strong>{' '}
              {company.company_name || 'Not provided'}
            </p>
            <p>
              <strong>Contact Person:</strong>{' '}
              {company.full_name}
            </p>
            <p>
              <strong>Email:</strong> {company.email}
            </p>
            <p>
              <strong>Industry:</strong>{' '}
              {company.industry || 'Not provided'}
            </p>
          </div>

          <div className="dashboard-card">
            <h3>Contact Details</h3>
            <p>
              <strong>Phone:</strong>{' '}
              {company.contact_phone || 'Not provided'}
            </p>
            <p>
              <strong>Location:</strong>{' '}
              {company.location || 'Not provided'}
            </p>
            <p>
              <strong>Website:</strong>{' '}
              {company.website || 'Not provided'}
            </p>
          </div>

          <div className="dashboard-card">
            <h3>About the Company</h3>
            <p>
              {company.description || 'No company description added yet.'}
            </p>
          </div>

        </div>
      )}

    </div>
  )
}

export default CompanyDashboard
