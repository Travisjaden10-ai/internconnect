


import { useEffect, useState } from 'react'

function CompanyVacancies() {
  const [vacancies, setVacancies] = useState([])
  const [performance, setPerformance] = useState([])
  const [loading, setLoading] = useState(true)
  const [performanceLoading, setPerformanceLoading] = useState(true)
  const [message, setMessage] = useState('')
  const [editingVacancy, setEditingVacancy] = useState(null)
  const [saving, setSaving] = useState(false)

  const [formData, setFormData] = useState({
    title: '',
    description: '',
    requirements: '',
    location: '',
    work_mode: 'onsite',
    stipend: '0',
    duration: '',
    start_date: '',
    application_deadline: '',
    status: 'open'
  })

  useEffect(() => {
    fetchVacancies()
    fetchPerformance()
  }, [])

  // Fetch company vacancies
  const fetchVacancies = async () => {
    try {
      const response = await fetch(
        'http://localhost/internconnect/backend/api/get_company_vacancies.php',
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

  // Fetch vacancy performance
  const fetchPerformance = async () => {
    try {
      const response = await fetch(
        'http://localhost/internconnect/backend/api/get_vacancy_performance.php',
        {
          method: 'GET',
          credentials: 'include'
        }
      )

      const result = await response.json()

      if (response.ok && result.success) {
        setPerformance(result.vacancies)
      } else {
        console.error(result.message || 'Unable to load performance.')
      }
    } catch (error) {
      console.error('Performance error:', error)
    } finally {
      setPerformanceLoading(false)
    }
  }

  // Open edit form with existing vacancy details
  const handleEdit = (vacancy) => {
    setEditingVacancy(vacancy.id)

    setFormData({
      title: vacancy.title || '',
      description: vacancy.description || '',
      requirements: vacancy.requirements || '',
      location: vacancy.location || '',
      work_mode: vacancy.work_mode || 'onsite',
      stipend: vacancy.stipend ?? '0',
      duration: vacancy.duration || '',
      start_date: vacancy.start_date || '',
      application_deadline: vacancy.application_deadline || '',
      status: vacancy.status || 'open'
    })

    setMessage('')
  }

  // Handle form changes
  const handleChange = (e) => {
    setFormData({
      ...formData,
      [e.target.name]: e.target.value
    })
  }

  // Cancel editing
  const handleCancel = () => {
    setEditingVacancy(null)
    setMessage('')
  }

  // Delete vacancy
  const handleDelete = async (vacancyId) => {
    const confirmed = window.confirm(
      'Are you sure you want to delete this vacancy? This action cannot be undone.'
    )

    if (!confirmed) return

    try {
      setMessage('')

      const response = await fetch(
        'http://localhost/internconnect/backend/api/delete_vacancy.php',
        {
          method: 'POST',
          credentials: 'include',
          headers: {
            'Content-Type': 'application/json'
          },
          body: JSON.stringify({
            vacancy_id: vacancyId
          })
        }
      )

      const result = await response.json()

      if (response.ok && result.success) {
        setMessage('Vacancy deleted successfully!')
        await fetchVacancies()
        await fetchPerformance()
      } else {
        setMessage(result.message || 'Unable to delete vacancy.')
      }
    } catch (error) {
      console.error(error)
      setMessage('Unable to connect to the server.')
    }
  }

  // Save updated vacancy
  const handleUpdate = async (e) => {
    e.preventDefault()
    setMessage('')

    try {
      setSaving(true)

      const response = await fetch(
        'http://localhost/internconnect/backend/api/update_vacancy.php',
        {
          method: 'POST',
          credentials: 'include',
          headers: {
            'Content-Type': 'application/json'
          },
          body: JSON.stringify({
            ...formData,
            vacancy_id: editingVacancy
          })
        }
      )

      const result = await response.json()

      if (response.ok && result.success) {
        setMessage('Vacancy updated successfully!')
        setEditingVacancy(null)
        await fetchVacancies()
        await fetchPerformance()
      } else {
        setMessage(result.message || 'Unable to update vacancy.')
      }
    } catch (error) {
      console.error(error)
      setMessage('Unable to connect to the server.')
    } finally {
      setSaving(false)
    }
  }

  // Find performance data for a particular vacancy
  const getVacancyPerformance = (vacancyId) => {
    return performance.find(
      (item) => Number(item.vacancy_id) === Number(vacancyId)
    )
  }

  // Find the most popular vacancy
  const mostPopular = performance.length > 0
    ? performance.reduce((highest, current) =>
        Number(current.total_applications) >
        Number(highest.total_applications)
          ? current
          : highest
      )
    : null

  return (
    <div className="dashboard-page">

      <div className="dashboard-header">
        <h1>My Posted Vacancies</h1>
        <p>View and manage the internship opportunities you have posted.</p>
      </div>

      {message && (
        <div className="form-message">
          {message}
        </div>
      )}

      {/* MOST POPULAR VACANCY */}
      {!performanceLoading && mostPopular && (
        <div className="dashboard-card">
          <h2>Most Popular Vacancy</h2>

          <h3>{mostPopular.vacancy_title}</h3>

          <p>
            <strong>Total Applications:</strong>{' '}
            {mostPopular.total_applications}
          </p>
        </div>
      )}

      {loading && <p>Loading vacancies...</p>}

      {!loading && vacancies.length === 0 && (
        <div className="dashboard-card">
          <p>You have not posted any vacancies yet.</p>
        </div>
      )}

      {!loading && vacancies.map((vacancy) => {
        const stats = getVacancyPerformance(vacancy.id)

        return (
          <div className="dashboard-card" key={vacancy.id}>

            {editingVacancy === vacancy.id ? (

              // EDIT FORM
              <div>
                <h2>Edit Vacancy</h2>

                <form onSubmit={handleUpdate}>

                  <label>Internship Title</label>
                  <input
                    type="text"
                    name="title"
                    value={formData.title}
                    onChange={handleChange}
                    maxLength="150"
                    required
                  />

                  <label>Description</label>
                  <textarea
                    name="description"
                    value={formData.description}
                    onChange={handleChange}
                    rows="5"
                    required
                  />

                  <label>Requirements</label>
                  <textarea
                    name="requirements"
                    value={formData.requirements}
                    onChange={handleChange}
                    rows="4"
                  />

                  <label>Location</label>
                  <input
                    type="text"
                    name="location"
                    value={formData.location}
                    onChange={handleChange}
                  />

                  <label>Work Mode</label>
                  <select
                    name="work_mode"
                    value={formData.work_mode}
                    onChange={handleChange}
                  >
                    <option value="onsite">Onsite</option>
                    <option value="remote">Remote</option>
                    <option value="hybrid">Hybrid</option>
                  </select>

                  <label>Monthly Stipend</label>
                  <input
                    type="number"
                    name="stipend"
                    min="0"
                    step="0.01"
                    value={formData.stipend}
                    onChange={handleChange}
                  />

                  <label>Internship Duration</label>
                  <input
                    type="text"
                    name="duration"
                    value={formData.duration}
                    onChange={handleChange}
                  />

                  <label>Start Date</label>
                  <input
                    type="date"
                    name="start_date"
                    value={formData.start_date}
                    onChange={handleChange}
                  />

                  <label>Application Deadline</label>
                  <input
                    type="date"
                    name="application_deadline"
                    value={formData.application_deadline}
                    onChange={handleChange}
                  />

                  <label>Vacancy Status</label>
                  <select
                    name="status"
                    value={formData.status}
                    onChange={handleChange}
                  >
                    <option value="open">Open</option>
                    <option value="draft">Draft</option>
                    <option value="closed">Closed</option>
                  </select>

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
                    onClick={handleCancel}
                    disabled={saving}
                  >
                    Cancel
                  </button>

                </form>
              </div>

            ) : (

              // VACANCY DETAILS
              <div>
                <h2>{vacancy.title}</h2>

                <p><strong>Description:</strong> {vacancy.description}</p>

                <p><strong>Requirements:</strong> {vacancy.requirements || 'Not specified'}</p>

                <p><strong>Location:</strong> {vacancy.location || 'Not specified'}</p>

                <p><strong>Work Mode:</strong> {vacancy.work_mode}</p>

                <p><strong>Monthly Stipend:</strong> {vacancy.stipend}</p>

                <p><strong>Duration:</strong> {vacancy.duration || 'Not specified'}</p>

                <p><strong>Start Date:</strong> {vacancy.start_date || 'Not specified'}</p>

                <p><strong>Application Deadline:</strong> {vacancy.application_deadline || 'Not specified'}</p>

                <p><strong>Status:</strong> {vacancy.status}</p>

                {/* VACANCY PERFORMANCE */}
                <div className="dashboard-card">
                  <h3>Vacancy Performance</h3>

                  {performanceLoading ? (
                    <p>Loading performance...</p>
                  ) : stats ? (
                    <>
                      <p>
                        <strong>Total Applications:</strong>{' '}
                        {stats.total_applications}
                      </p>

                      <p>
                        <strong>Pending:</strong>{' '}
                        {stats.pending_applications}
                      </p>

                      <p>
                        <strong>Accepted:</strong>{' '}
                        {stats.accepted_applications}
                      </p>

                      <p>
                        <strong>Rejected:</strong>{' '}
                        {stats.rejected_applications}
                      </p>
                    </>
                  ) : (
                    <p>No performance data available.</p>
                  )}
                </div>

                <button
                  type="button"
                  className="auth-btn"
                  onClick={() => handleEdit(vacancy)}
                >
                  Edit Vacancy
                </button>

                <button
                  type="button"
                  className="auth-btn"
                  onClick={() => handleDelete(vacancy.id)}
                >
                  Delete Vacancy
                </button>
              </div>

            )}

          </div>
        )
      })}

    </div>
  )
}

export default CompanyVacancies
