import '@fontsource-variable/plus-jakarta-sans'
import './index.css'
import { createRoot } from 'react-dom/client'
import { BrowserRouter } from 'react-router'
import App from './App'
import { ToastProvider } from './components/ui'
import { SesiProvider } from './lib/sesi'

createRoot(document.getElementById('root')).render(
  <BrowserRouter>
    <ToastProvider>
      <SesiProvider>
        <App />
      </SesiProvider>
    </ToastProvider>
  </BrowserRouter>,
)
