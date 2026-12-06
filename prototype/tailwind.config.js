/** Thème partagé des six écrans. Compatible avec Tailwind CSS 3.4. */
module.exports = {
  content: ['./*.html', './js/*.js'],
  theme: {
    extend: {
      colors: {
        sable: '#FAF7F2',
        canopee: '#143628',
        cuir: '#B85D3B',
        laiton: '#C89B5B'
      },
      fontFamily: {
        serif: ['Fraunces', 'Georgia', 'serif'],
        sans: ['Plus Jakarta Sans', 'Arial', 'sans-serif']
      },
      minHeight: {
        tactile: '48px'
      },
      borderRadius: {
        carte: '18px'
      }
    }
  },
  plugins: []
};
