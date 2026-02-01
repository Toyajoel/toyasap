class VoiceRecorder {
    constructor() {
        this.mediaRecorder = null;
        this.audioChunks = [];
        this.isRecording = false;
        this.isPaused = false;
        this.startTime = null;
        this.pausedDuration = 0;
        this.timerInterval = null;

        this.initElements();
        this.setupListeners();
    }

    initElements() {
        this.elements = {
            voiceButton: document.getElementById('voiceButton'),
            voiceRecorder: document.getElementById('voiceRecorder'),
            pauseButton: document.getElementById('pauseButton'),
            cancelButton: document.getElementById('cancelButton'),
            sendButton: document.getElementById('sendButton'),
            timer: document.getElementById('timer'),
            audioPlayback: document.getElementById('audioPlayback'),
            messageForm: document.getElementById('chatBox')
        };
    }

    setupListeners() {
        this.elements.voiceButton.addEventListener('click', () => this.toggleRecording());
        this.elements.pauseButton.addEventListener('click', () => this.togglePause());
        this.elements.cancelButton.addEventListener('click', () => this.cancelRecording());
        this.elements.sendButton.addEventListener('click', () => this.sendRecording());
    }

    async toggleRecording() {
        if (!this.isRecording) {
            await this.startRecording();
        } else {
            this.stopRecording();
        }
    }

    async startRecording() {
        try {
            const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
            this.mediaRecorder = new MediaRecorder(stream);

            this.mediaRecorder.ondataavailable = e => {
                if (e.data.size > 0) this.audioChunks.push(e.data);
            };

            this.mediaRecorder.onstop = () => {
                const audioBlob = new Blob(this.audioChunks, { type: 'audio/webm' });
                console.log("Type de fichier :", audioBlob.type);
                this.elements.audioPlayback.src = URL.createObjectURL(audioBlob);
                this.elements.audioPlayback.style.display = 'block';
                stream.getTracks().forEach(track => track.stop());
            };

            this.mediaRecorder.start(100);
            this.isRecording = true;
            this.startTime = Date.now();
            this.startTimer();
            this.updateUI();

        } catch (error) {
            console.error("Erreur microphone:", error);
            alert("Veuillez vérifier que votre microphone est disponible et que vous avez accordé les autorisations nécessaires.");
        }
    }

    stopRecording() {
        if (this.mediaRecorder && this.mediaRecorder.state === 'recording') {
            this.mediaRecorder.stop();
        }
        this.isRecording = false;
        clearInterval(this.timerInterval);
        this.updateUI();
    }

    togglePause() {
        if (!this.isRecording) return;

        if (this.isPaused) {
            this.mediaRecorder.resume();
            this.startTime = Date.now() - this.pausedDuration;
            this.startTimer();
        } else {
            this.mediaRecorder.pause();
            this.pausedDuration = Date.now() - this.startTime;
            clearInterval(this.timerInterval);
        }

        this.isPaused = !this.isPaused;
        this.updateUI();
    }

    startTimer() {
        clearInterval(this.timerInterval);
        this.timerInterval = setInterval(() => {
            const elapsed = this.isPaused ? this.pausedDuration : Date.now() - this.startTime;
            const totalSec = Math.floor(elapsed / 1000);
            const minutes = Math.floor(totalSec / 60).toString().padStart(2, '0');
            const seconds = (totalSec % 60).toString().padStart(2, '0');
            this.elements.timer.textContent = `${minutes}:${seconds}`;
        }, 200);
    }

    cancelRecording() {
        this.stopRecording();
        this.audioChunks = [];
        this.pausedDuration = 0;
        this.elements.voiceRecorder.style.display = 'none';
        this.elements.timer.textContent = '00:00';
        this.elements.audioPlayback.style.display = 'none';
    }
async sendRecording() {
    if (this.audioChunks.length === 0) return;

    const audioBlob = new Blob(this.audioChunks, { type: 'audio/webm' });
    const formData = new FormData(this.elements.messageForm);
    
    // Ajoutez le Blob audio au FormData
    formData.append('audio', audioBlob, `voice_${Date.now()}.webm`);

    try {
        const response = await fetch('php/send-groupe-audio.php', {
            method: 'POST',
            body: formData
        });

        if (!response.ok) {
            throw new Error(`HTTP error! Status: ${response.status}`);
        }

        const result = await response.json();
        if (result.status === 'success') {
            this.cancelRecording();
            this.refreshMessages(); // Rafraîchir les messages
        } else {
            console.error(result.message);
        }
    } catch (error) {
        console.error("Erreur:", error);
        alert("Une erreur s'est produite lors de l'envoi de l'enregistrement.");
    }
}

refreshMessages() {
    const groupId = this.elements.messageForm.querySelector('input[name="group_id"]').value;

    fetch('php/get-group-chat.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: new URLSearchParams({ group_id: groupId })
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Erreur lors de la récupération des messages');
        }
        return response.text();
    })
    .then(html => {
        const messageList = document.getElementById('messageList');
        messageList.innerHTML = html; // Met à jour la liste des messages
    })
    .catch(error => {
        console.error("Erreur lors du rafraîchissement des messages:", error);
    });
}

    updateUI() {
        const { voiceButton, voiceRecorder, pauseButton } = this.elements;

        if (this.isRecording) {
            voiceRecorder.style.display = 'flex';
            voiceButton.innerHTML = '<i class="fas fa-stop"></i>';
            voiceButton.style.color = 'red';

            pauseButton.innerHTML = this.isPaused ? '<i class="fas fa-play"></i>' : '<i class="fas fa-pause"></i>';
        } else {
            voiceButton.innerHTML = '<i class="fas fa-microphone"></i>';
            voiceButton.style.color = 'red';
        }
    }
}

// Initialisation
document.addEventListener('DOMContentLoaded', () => {
    new VoiceRecorder();
});