import './App.css'
import PostVacancy from './pages/postvacancy'
import { Routes, Route } from 'react-router-dom'
import Home from './pages/home'
import Login from './pages/login'
import Register from './pages/register'
import Dashboard from './pages/dashboard'
import CompanyDashboard from './pages/companydashboard'
import CompanyVacancies from './pages/companyvacancies'
import StudentVacancies from './pages/studentvacancies'
import MyApplications from './pages/myapplications'
import CompanyApplications from "./pages/companyapplications";
import StudentNotifications from './pages/studentnotifications';
function App() {
  return (
    <Routes>
      <Route path="/" element={<Home />} />
      <Route path="/login" element={<Login />} />
      <Route path="/register" element={<Register />} />
      <Route path="/dashboard/company/post-vacancy" element={<PostVacancy />} /> 
      <Route path="/dashboard/company/vacancies" element={<CompanyVacancies />} />
      <Route path="/dashboard/student" element={<Dashboard />} />
      <Route path="/dashboard/company" element={<CompanyDashboard />} />
      <Route path="/dashboard/student/vacancies" element={<StudentVacancies />} />
      <Route
  path="/dashboard/student/applications"
  element={<MyApplications />}
/>
<Route
    path="/dashboard/company/applications"
    element={<CompanyApplications />}
/>
<Route
    path="/dashboard/student/notifications"
    element={<StudentNotifications />}
/>
    </Routes>
  )
}

export default App
