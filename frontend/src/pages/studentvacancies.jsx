

import { useEffect, useState } from 'react'

function StudentVacancies() {
  const [vacancies, setVacancies] = useState([])
  const [loading, setLoading] = useState(true)
  const [message, setMessage] = useState('')
  const [searchTerm, setSearchTerm] = useState('')
  const [workMode, setWorkMode] = useState('all')

  const [selectedVacancy, setSelectedVacancy] = useState(null)
  const [coverLetter, setCoverLetter] = useState('')
  const [cv, setCv] = useState(null)
  const [submitting, setSubmitting] = useState(false)

  useEffect(() => {
    fetchVacancies()
  }, [])

  // Fetch open vacancies
  const fetchVacancies = async () => {
    try {
      const response = await fetch(
        'http://localhost/internconnect/backend/api/get_open_vacancies.php',
        {
          method: 'GET',
          credentials: 'include'
        }
      )

      const result = await response.json()

      if (response.ok && result.success) {
        setVacancies(result.vacancies)
      } else {
        setMessage(result.message || 'Unable to load vacancies.')
      }
    } catch (error) {
      console.error(error)
      setMessage('Unable to connect to the server.')
    } finally {
      setLoading(false)
    }
  }

  // Search and filter vacancies
  const filteredVacancies = vacancies.filter((vacancy) => {
    const search = searchTerm.toLowerCase()

    const matchesSearch =
      vacancy.title.toLowerCase().includes(search) ||
      (vacancy.company_name || '').toLowerCase().includes(search) ||
      (vacancy.location || '').toLowerCase().includes(search)

    const matchesWorkMode =
      workMode === 'all' || vacancy.work_mode === workMode

    return matchesSearch && matchesWorkMode
  })

  // Open application form
  const handleApply = (vacancy) => {
    setSelectedVacancy(vacancy)
    setCoverLetter('')
    setCv(null)
    setMessage('')
  }

  // Submit application
  const handleSubmitApplication = async (e) => {
    e.preventDefault()

    if (!cv) {
      setMessage('Please upload your CV.')
      return
    }

    try {
      setSubmitting(true)
      setMessage('')

      const formData = new FormData()

      formData.append('vacancy_id', selectedVacancy.id)
      formData.append('cover_letter', coverLetter)
      formData.append('cv', cv)

      const response = await fetch(
        'http://localhost/internconnect/backend/api/apply_vacancy.php',
        {
          method: 'POST',
          credentials: 'include',
          body: formData
        }
      )

      const result = await response.json()

      if (response.ok && result.success) {
        setMessage('Your application was submitted successfully!')
        setSelectedVacancy(null)
        setCoverLetter('')
        setCv(null)
      } else {
        setMessage(result.message || 'Unable to submit application.')
      }

    } catch (error) {
      console.error(error)
      setMessage('Unable to connect to the server.')
    } finally {
      setSubmitting(false)
    }
  }

  return (
    <div className="dashboard-page">

      <div className="dashboard-header">
        <h1>Available Internships</h1>
        <p>Explore internship opportunities from different companies.</p>
      </div>

      {message && (
        <div className="form-message">
          {message}
        </div>
      )}

      {/* Application Form */}
      {selectedVacancy && (
        <div className="dashboard-card">

          <h2>Apply for {selectedVacancy.title}</h2>

          <p>
            <strong>Company:</strong> {selectedVacancy.company_name}
          </p>

          <form onSubmit={handleSubmitApplication}>

            <label>Cover Letter</label>

            <textarea
              value={coverLetter}
              onChange={(e) => setCoverLetter(e.target.value)}
              placeholder="Explain why you are suitable for this internship..."
              rows="6"
              required
            />

            <label>Upload CV (PDF, DOC or DOCX)</label>

            <input
              type="file"
              accept=".pdf,.doc,.docx"
              onChange={(e) => setCv(e.target.files[0] || null)}
              required
            />

            <p>
              <small>Maximum file size: 5 MB.</small>
            </p>

            <button
              type="submit"
              className="auth-btn"
              disabled={submitting}
            >
              {submitting ? 'Submitting...' : 'Submit Application'}
            </button>

            <button
              type="button"
              className="auth-btn"
              onClick={() => {
                setSelectedVacancy(null)
                setMessage('')
              }}
              disabled={submitting}
            >
              Cancel
            </button>

          </form>
        </div>
      )}

      {/* Search and filter */}
      <div className="dashboard-card">

        <label>Search internships</label>

        <input
          type="text"
          placeholder="Search by title, company or location..."
          value={searchTerm}
          onChange={(e) => setSearchTerm(e.target.value)}
        />

        <label>Filter by Work Mode</label>

        <select
          value={workMode}
          onChange={(e) => setWorkMode(e.target.value)}
        >
          <option value="all">All Work Modes</option>
          <option value="onsite">Onsite</option>
          <option value="remote">Remote</option>
          <option value="hybrid">Hybrid</option>
        </select>

      </div>

      {loading && <p>Loading internships...</p>}

      {!loading && vacancies.length === 0 && !message && (
        <div className="dashboard-card">
          <p>No open internships are currently available.</p>
        </div>
      )}

      {!loading && filteredVacancies.length === 0 && vacancies.length > 0 && (
        <div className="dashboard-card">
          <p>No internships match your search.</p>
        </div>
      )}

      {!loading && filteredVacancies.length > 0 && (
        <div className="vacancies-list">

          {filteredVacancies.map((vacancy) => (

            <div className="dashboard-card" key={vacancy.id}>

              <h2>{vacancy.title}</h2>

              <p><strong>Company:</strong> {vacancy.company_name}</p>

              <p><strong>Description:</strong> {vacancy.description}</p>

              <p><strong>Location:</strong> {vacancy.location || 'Not specified'}</p>

              <p><strong>Work Mode:</strong> {vacancy.work_mode}</p>

              <p><strong>Monthly Stipend:</strong> {vacancy.stipend}</p>

              <p><strong>Duration:</strong> {vacancy.duration || 'Not specified'}</p>

              <p>
                <strong>Application Deadline:</strong>{' '}
                {vacancy.application_deadline || 'Not specified'}
              </p>

              <button
                type="button"
                className="auth-btn"
                onClick={() => handleApply(vacancy)}
              >
                Apply Now
              </button>

            </div>

          ))}

        </div>
      )}

    </div>
  )
}

export default StudentVacancies
