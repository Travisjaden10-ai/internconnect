
import { useState } from 'react'
import { Link } from 'react-router-dom'

function Register() {

  const [accountType, setAccountType] = useState('')

  const [formData, setFormData] = useState({
    full_name: '',
    registration_number: '',
    university: '',
    programme: '',
    company_name: '',
    contact_person: '',
    company_address: '',
    phone: '',
    email: '',
    password: '',
    confirmPassword: ''
  })

  const [message, setMessage] = useState('')
  const [loading, setLoading] = useState(false)

  // Update form fields
  const handleChange = (e) => {
    setFormData({
      ...formData,
      [e.target.name]: e.target.value
    })
  }

  // Submit registration form
  const handleSubmit = async (e) => {
    e.preventDefault()

    setMessage('')

    if (formData.password !== formData.confirmPassword) {
      setMessage('Passwords do not match.')
      return
    }

    if (formData.password.length < 8) {
      setMessage('Password must contain at least 8 characters.')
      return
    }

    const payload = {
      account_type: accountType,
      email: formData.email,
      password: formData.password
    }

    if (accountType === 'student') {
      payload.full_name = formData.full_name
      payload.registration_number = formData.registration_number
      payload.university = formData.university
      payload.programme = formData.programme
      payload.phone = formData.phone
    }

    if (accountType === 'company') {
      payload.company_name = formData.company_name
      payload.contact_person = formData.contact_person
      payload.company_address = formData.company_address
      payload.phone = formData.phone
    }

    try {
      setLoading(true)

      const response = await fetch(
        'http://localhost/internconnect/backend/api/register.php',
        {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json'
          },
          body: JSON.stringify(payload)
        }
      )

      const result = await response.json()

      if (response.ok && result.success) {
        setMessage(result.message)

        setFormData({
          full_name: '',
          registration_number: '',
          university: '',
          programme: '',
          company_name: '',
          contact_person: '',
          company_address: '',
          phone: '',
          email: '',
          password: '',
          confirmPassword: ''
        })

        setAccountType('')

      } else {
        setMessage(result.message || 'Registration failed.')
      }

    } catch (error) {
      console.error('Registration error:', error)
      setMessage('Could not connect to the server. Please try again.')

    } finally {
      setLoading(false)
    }
  }

  return (
    <div className="auth-page">

      <div className="auth-card register-card">

        <h1>Create Account</h1>

        <p>Join the InternConnect community</p>

        {message && (
          <div className="form-message">
            {message}
          </div>
        )}

        <form onSubmit={handleSubmit}>

          <label>Account Type</label>

          <select
            value={accountType}
            onChange={(e) => setAccountType(e.target.value)}
            required
          >
            <option value="">Select account type</option>
            <option value="student">Student</option>
            <option value="company">Company</option>
          </select>

          {/* STUDENT INFORMATION */}

          {accountType === 'student' && (
            <>
              <h3 className="form-section-title">
                Student Information
              </h3>

              <label>Full Name</label>
              <input
                type="text"
                name="full_name"
                value={formData.full_name}
                onChange={handleChange}
                placeholder="Enter your full name"
                required
              />

              <label>Registration Number</label>
              <input
                type="text"
                name="registration_number"
                value={formData.registration_number}
                onChange={handleChange}
                placeholder="Enter registration number"
                required
              />

              <label>University</label>
              <input
                type="text"
                name="university"
                value={formData.university}
                onChange={handleChange}
                placeholder="Enter university"
                required
              />

              <label>Programme of Study</label>
              <input
                type="text"
                name="programme"
                value={formData.programme}
                onChange={handleChange}
                placeholder="e.g. Computer Science"
                required
              />

              <label>Phone Number</label>
              <input
                type="tel"
                name="phone"
                value={formData.phone}
                onChange={handleChange}
                placeholder="Enter phone number"
                required
              />
            </>
          )}

          {/* COMPANY INFORMATION */}

          {accountType === 'company' && (
            <>
              <h3 className="form-section-title">
                Company Information
              </h3>

              <label>Company Name</label>
              <input
                type="text"
                name="company_name"
                value={formData.company_name}
                onChange={handleChange}
                placeholder="Enter company name"
                required
              />

              <label>Contact Person</label>
              <input
                type="text"
                name="contact_person"
                value={formData.contact_person}
                onChange={handleChange}
                placeholder="Enter contact person's name"
                required
              />

              <label>Company Address</label>
              <input
                type="text"
                name="company_address"
                value={formData.company_address}
                onChange={handleChange}
                placeholder="Enter company address"
                required
              />

              <label>Phone Number</label>
              <input
                type="tel"
                name="phone"
                value={formData.phone}
                onChange={handleChange}
                placeholder="Enter phone number"
                required
              />
            </>
          )}

          {/* COMMON ACCOUNT INFORMATION */}

          {accountType !== '' && (
            <>
              <h3 className="form-section-title">
                Account Information
              </h3>

              <label>Email Address</label>
              <input
                type="email"
                name="email"
                value={formData.email}
                onChange={handleChange}
                placeholder="Enter email address"
                required
              />

              <label>Password</label>
              <input
                type="password"
                name="password"
                value={formData.password}
                onChange={handleChange}
                placeholder="Create a password"
                minLength="8"
                required
              />

              <label>Confirm Password</label>
              <input
                type="password"
                name="confirmPassword"
                value={formData.confirmPassword}
                onChange={handleChange}
                placeholder="Confirm your password"
                minLength="8"
                required
              />

              <button
                type="submit"
                className="auth-btn"
                disabled={loading}
              >
                {loading ? 'Creating Account...' : 'Create Account'}
              </button>
            </>
          )}

        </form>

        <p>
          Already have an account?{' '}
          <Link to="/login">Login</Link>
        </p>

        <Link to="/">Back to Home</Link>

      </div>

    </div>
  )
}

export default Register
