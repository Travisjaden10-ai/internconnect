
import { useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'

function Login() {

  const navigate = useNavigate()

  const [formData, setFormData] = useState({
    email: '',
    password: ''
  })

  const [message, setMessage] = useState('')
  const [loading, setLoading] = useState(false)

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
        'http://localhost/internconnect/backend/api/login.php',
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

        // Store basic user details for the frontend
        sessionStorage.setItem(
          'user',
          JSON.stringify(result.user)
        )

        setMessage('Login successful!')

        if (result.user.role === 'student') {
          navigate('/dashboard/student')
        } else if (result.user.role === 'company') {
          navigate('/dashboard/company')
        }

      } else {
        setMessage(result.message || 'Login failed.')
      }

    } catch (error) {
      console.error('Login error:', error)
      setMessage('Unable to connect to the server.')

    } finally {
      setLoading(false)
    }
  }

  return (
    <div className="auth-page">

      <div className="auth-card">

        <h1>Welcome Back</h1>

        <p>Login to your InternConnect account</p>

        {message && (
          <div className="form-message">
            {message}
          </div>
        )}

        <form onSubmit={handleSubmit}>

          <label>Email Address</label>

          <input
            type="email"
            name="email"
            value={formData.email}
            onChange={handleChange}
            placeholder="Enter your email"
            required
          />

          <label>Password</label>

          <input
            type="password"
            name="password"
            value={formData.password}
            onChange={handleChange}
            placeholder="Enter your password"
            required
          />

          <button
            type="submit"
            className="auth-btn"
            disabled={loading}
          >
            {loading ? 'Logging in...' : 'Login'}
          </button>

        </form>

        <p>
          Don't have an account?{' '}
          <Link to="/register">Register</Link>
        </p>

        <Link to="/">Back to Home</Link>

      </div>

    </div>
  )
}

export default Login

