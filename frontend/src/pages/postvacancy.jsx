
import { useState } from 'react'

function PostVacancy() {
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

  const [loading, setLoading] = useState(false)
  const [message, setMessage] = useState('')

  const handleChange = (e) => {
    setFormData({
      ...formData,
      [e.target.name]: e.target.value
    })
  }

  const handleSubmit = async (e) => {
    e.preventDefault()
    setMessage('')

    try {
      setLoading(true)

      const response = await fetch(
        'http://localhost/internconnect/backend/api/create_vacancy.php',
        {
          method: 'POST',
          credentials: 'include',
          headers: {
            'Content-Type': 'application/json'
          },
          body: JSON.stringify(formData)
        }
      )

      const responseText = await response.text()

console.log("HTTP Status:", response.status)
console.log("Server Response:", responseText)

const result = JSON.parse(responseText)

      if (response.ok && result.success) {
        setMessage('Internship vacancy posted successfully!')

        setFormData({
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
      } else {
        setMessage(result.message || 'Unable to post vacancy.')
      }
    } catch (error) {
      console.error(error)
      setMessage('Unable to connect to the server.')
    } finally {
      setLoading(false)
    }
  }

  return (
    <div className="dashboard-page">
      <div className="dashboard-header">
        <h1>Post an Internship</h1>
        <p>Create a new internship opportunity for students.</p>
      </div>

      {message && (
        <div className="form-message">
          {message}
        </div>
      )}

      <div className="dashboard-card">
        <form onSubmit={handleSubmit}>

          <label>Internship Title</label>
          <input
            type="text"
            name="title"
            value={formData.title}
            onChange={handleChange}
            placeholder="e.g. Web Development Intern"
            maxLength="150"
            required
          />

          <label>Description</label>
          <textarea
            name="description"
            value={formData.description}
            onChange={handleChange}
            placeholder="Describe the internship opportunity..."
            rows="5"
            required
          />

          <label>Requirements</label>
          <textarea
            name="requirements"
            value={formData.requirements}
            onChange={handleChange}
            placeholder="List the required skills and qualifications..."
            rows="4"
          />

          <label>Location</label>
          <input
            type="text"
            name="location"
            value={formData.location}
            onChange={handleChange}
            placeholder="e.g. Harare"
            maxLength="150"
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
            placeholder="e.g. 6 months"
            maxLength="100"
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
            disabled={loading}
          >
            {loading ? 'Posting...' : 'Post Internship'}
          </button>

        </form>
      </div>
    </div>
  )
}

export default PostVacancy
