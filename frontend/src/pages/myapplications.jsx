
import { useEffect, useState } from 'react'

function MyApplications() {
  const [applications, setApplications] = useState([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')

  useEffect(() => {
    fetchApplications()
  }, [])

  const fetchApplications = async () => {
    try {
      const response = await fetch(
        'http://localhost/internconnect/backend/api/get_student_applications.php',
        {
          method: 'GET',
          credentials: 'include'
        }
      )

      const result = await response.json()

      if (response.ok && result.success) {
        setApplications(result.applications)
      } else {
        setError(result.message || 'Unable to load applications.')
      }
    } catch (err) {
      console.error(err)
      setError('Unable to connect to the server.')
    } finally {
      setLoading(false)
    }
  }

  const formatDate = (date) => {
    if (!date) return 'Not available'

    return new Date(date).toLocaleDateString()
  }

  const getStatusClass = (status) => {
    switch (status?.toLowerCase()) {
      case 'accepted':
        return 'status-accepted'
      case 'rejected':
        return 'status-rejected'
      default:
        return 'status-pending'
    }
  }

  if (loading) {
    return (
      <div className="dashboard-page">
        <p>Loading your applications...</p>
      </div>
    )
  }

  if (error) {
    return (
      <div className="dashboard-page">
        <h2>Applications Error</h2>
        <p>{error}</p>
      </div>
    )
  }

  return (
    <div className="dashboard-page">
      <div className="dashboard-header">
        <h1>My Applications</h1>
        <p>Track the internships you have applied for.</p>
      </div>

      {applications.length === 0 ? (
        <div className="dashboard-card">
          <h3>No Applications Yet</h3>
          <p>You have not applied for any internships.</p>
        </div>
      ) : (
        <div className="vacancies-list">
          {applications.map((application) => (
            <div className="dashboard-card" key={application.id}>
              <h2>{application.vacancy_title}</h2>

              <p>
                <strong>Company:</strong> {application.company_name}
              </p>

              <p>
                <strong>Location:</strong> {application.location || 'Not specified'}
              </p>

              <p>
                <strong>Work Mode:</strong> {application.work_mode || 'Not specified'}
              </p>

              <p>
                <strong>Date Applied:</strong> {formatDate(application.applied_at)}
              </p>

              <p>
                <strong>Application Status:</strong>{' '}
                <span className={getStatusClass(application.status)}>
                  {application.status}
                </span>
              </p>

              <div>
                <strong>Cover Letter:</strong>
                <p>{application.cover_letter}</p>
              </div>
            </div>
          ))}
        </div>
      )}

      <button
        className="auth-btn"
        onClick={() => window.location.href = '/dashboard/student'}
      >
        Back to Dashboard
      </button>
    </div>
  )
}

export default MyApplications
