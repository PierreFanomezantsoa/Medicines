import axios from 'axios'

const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL || 'http://localhost:8000/api'
})

export default {
  // Patients
  getPatients: () => api.get('/patients'),
  createPatient: (data) => api.post('/patients', data),
  updatePatient: (id, data) => api.put(`/patients/${id}`, data),
  deletePatient: (id) => api.delete(`/patients/${id}`),

  // Medecins
  getMedecins: () => api.get('/medecins'),
  createMedecin: (data) => api.post('/medecins', data),
  updateMedecin: (id, data) => api.put(`/medecins/${id}`, data),
  deleteMedecin: (id) => api.delete(`/medecins/${id}`),

  // RendezVous
  getRdvs: () => api.get('/rdv'),
  createRdv: (data) => api.post('/rdv', data),
  updateRdv: (id, data) => api.put(`/rdv/${id}`, data),
  deleteRdv: (id) => api.delete(`/rdv/${id}`),
  
  // Factures
  getFactures: () => api.get('/factures'),
  // For factures we may send FormData (file upload). Axios will set multipart headers automatically.
  createFacture: (data) => api.post('/factures', data),
  updateFacture: (id, data) => {
    // If sending FormData (with file), transform to POST + _method=PUT for Laravel to parse files
    if (typeof FormData !== 'undefined' && data instanceof FormData) {
      data.append('_method', 'PUT')
      return api.post(`/factures/${id}`, data)
    }
    return api.put(`/factures/${id}`, data)
  },
  deleteFacture: (id) => api.delete(`/factures/${id}`),
}
