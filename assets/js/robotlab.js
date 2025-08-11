// ./assets/js/robot_lab.js (Fixed icon display and added basic assembly logic)

document.addEventListener('DOMContentLoaded', () => {
    const robotCanvas = document.getElementById('robotCanvas');
    const missionCanvas = document.getElementById('missionCanvas');
    const saveModal = document.getElementById('saveModal');
    const loadModal = document.getElementById('loadModal');
    const projectNameInput = document.getElementById('projectNameInput');
    const projectsList = document.getElementById('projectsList');
    const robotColor = document.getElementById('robotColor');
    let selectedElement = null;
    let robotElements = [];
    let assembledRobot = null; // To track the main robot body for assembly

    // Enable drag and drop for robot items and parts
    const draggableItems = document.querySelectorAll('.robot-item, .part-item');
    draggableItems.forEach(item => {
        item.draggable = true;
        item.addEventListener('dragstart', (e) => {
            const isModel = item.classList.contains('robot-item');
            e.dataTransfer.setData('isModel', isModel);
            e.dataTransfer.setData('type', isModel ? item.dataset.type : item.dataset.part);
            e.dataTransfer.setData('model', isModel ? item.dataset.model : '');
        });
    });

    // Drop zone for workspace
    robotCanvas.addEventListener('dragover', (e) => e.preventDefault());
    robotCanvas.addEventListener('drop', (e) => {
        e.preventDefault();
        const isModel = e.dataTransfer.getData('isModel') === 'true';
        const type = e.dataTransfer.getData('type');
        const model = e.dataTransfer.getData('model');
        if (isModel) {
            // For models, create a new base robot
            createRobotBase(type, model, e.offsetX, e.offsetY);
        } else {
            // For parts, if there's an assembled robot, attach to it; else create standalone
            if (assembledRobot) {
                attachPartToRobot(type, e.offsetX - assembledRobot.offsetLeft, e.offsetY - assembledRobot.offsetTop);
            } else {
                createStandalonePart(type, e.offsetX, e.offsetY);
            }
        }
    });

    // Create robot base (model)
    function createRobotBase(type, model, x, y) {
        if (assembledRobot) return alert('Only one base robot allowed. Clear workspace to start new.');
        const element = document.createElement('div');
        element.classList.add('robot-element', 'robot-base');
        element.style.left = `${x}px`;
        element.style.top = `${y}px`;
        element.style.width = '120px'; // Larger for base
        element.style.height = '120px';
        element.dataset.type = type;
        element.dataset.model = model;
        element.innerHTML = getElementIcon(type, model, true);
        robotCanvas.appendChild(element);
        robotElements.push(element);
        assembledRobot = element;
        makeDraggable(element);
    }

    // Create standalone part (if no base)
    function createStandalonePart(type, x, y) {
        const element = document.createElement('div');
        element.classList.add('robot-element', 'robot-part');
        element.style.left = `${x}px`;
        element.style.top = `${y}px`;
        element.dataset.type = type;
        element.innerHTML = getElementIcon(type, '', false);
        robotCanvas.appendChild(element);
        robotElements.push(element);
        makeDraggable(element);
    }

    // Attach part to robot base (simulate assembly by adding child div)
    function attachPartToRobot(type, relX, relY) {
        const part = document.createElement('div');
        part.classList.add('robot-part-attached');
        part.style.position = 'absolute';
        part.style.left = `${relX}px`;
        part.style.top = `${relY}px`;
        part.style.width = '30px';
        part.style.height = '30px';
        part.innerHTML = getElementIcon(type, '', false);
        assembledRobot.appendChild(part);
        robotElements.push(part); // Track attached parts too
    }

    // Get icon for element (fixed to handle correctly)
    function getElementIcon(type, model, isBase = false) {
        let icon = '';
        if (model) {
            // Models
            if (model === 'small-car') icon = '🚗';
            else if (model === 'walking-robot') icon = '🤖';
            else if (model === 'robot-arm') icon = '🦾';
            else if (model === 'led-robot') icon = '💡';
        } else {
            // Parts
            if (type === 'head') icon = '🗣️';
            else if (type === 'body') icon = '📦';
            else if (type === 'arms') icon = '💪';
            else if (type === 'wheels') icon = '⚙️';
            else if (type === 'sensors') icon = '📡';
        }
        return isBase ? `<span style="font-size: 48px;">${icon}</span>` : icon;
    }

    // Make element draggable
    function makeDraggable(element) {
        let isDragging = false;
        let startX, startY;
        element.addEventListener('mousedown', (e) => {
            isDragging = true;
            startX = e.clientX - element.offsetLeft;
            startY = e.clientY - element.offsetTop;
            selectElement(element);
        });
        document.addEventListener('mousemove', (e) => {
            if (isDragging) {
                element.style.left = `${e.clientX - startX}px`;
                element.style.top = `${e.clientY - startY}px`;
            }
        });
        document.addEventListener('mouseup', () => isDragging = false);
    }

    // Select element
    function selectElement(el) {
        robotElements.forEach(elem => elem.classList.remove('active'));
        el.classList.add('active');
        selectedElement = el;
    }

    // Motion controls (applied to selected or assembled robot)
    const motionBtns = document.querySelectorAll('.control-btn[data-action]');
    motionBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            const target = selectedElement || assembledRobot;
            if (!target) return alert('Select a robot element first!');
            const action = btn.dataset.action;
            if (action === 'forward') target.style.top = `${parseInt(target.style.top) - 20}px`;
            if (action === 'backward') target.style.top = `${parseInt(target.style.top) + 20}px`;
            if (action === 'left') target.style.left = `${parseInt(target.style.left) - 20}px`;
            if (action === 'right') target.style.left = `${parseInt(target.style.left) + 20}px`;
            if (action === 'jump') target.classList.add('robotJump');
            if (action === 'rotate') target.classList.add('robotRotate');
            setTimeout(() => {
                target.classList.remove('robotJump', 'robotRotate');
            }, 1000);
        });
    });

    // Effects controls
    robotColor.addEventListener('input', () => {
        if (selectedElement) selectedElement.style.backgroundColor = robotColor.value;
    });
    const ledOnBtn = document.querySelector('[data-action="led-on"]');
    const ledOffBtn = document.querySelector('[data-action="led-off"]');
    const soundBtn = document.querySelector('[data-action="sound"]');
    ledOnBtn.addEventListener('click', () => {
        if (selectedElement) selectedElement.classList.add('led-active');
    });
    ledOffBtn.addEventListener('click', () => {
        if (selectedElement) selectedElement.classList.remove('led-active');
    });
    soundBtn.addEventListener('click', () => {
        if (selectedElement) {
            // Simulate sound (could add audio element)
            alert('Robot sound played!');
        }
    });

    // Mission controls (unchanged)
    const missionBtns = document.querySelectorAll('.mission-btn');
    missionBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            const mission = btn.dataset.mission;
            missionCanvas.innerHTML = ''; // Clear previous
            if (mission === 'push-object') {
                const obj = document.createElement('div');
                obj.classList.add('mission-object');
                obj.style.left = '200px';
                obj.style.top = '50px';
                obj.innerHTML = '📦';
                missionCanvas.appendChild(obj);
                if (selectedElement) {
                    // Simulate push
                    selectedElement.style.animation = 'robotMove 2s';
                    setTimeout(() => obj.style.left = '300px', 1000);
                }
            }
            if (mission === 'led-sequence') {
                if (selectedElement) selectedElement.classList.add('led-active');
                setTimeout(() => selectedElement.classList.remove('led-active'), 2000);
            }
            if (mission === 'maze-solver') {
                // Simple maze simulation
                const maze = document.createElement('div');
                maze.classList.add('target-zone');
                maze.style.width = '100px';
                maze.style.height = '100px';
                maze.style.left = '150px';
                maze.style.top = '50px';
                missionCanvas.appendChild(maze);
                if (selectedElement) selectedElement.style.left = '200px'; // "Solve"
            }
            if (mission === 'dance') {
                if (selectedElement) {
                    selectedElement.classList.add('robotRotate', 'robotJump');
                    setTimeout(() => selectedElement.classList.remove('robotRotate', 'robotJump'), 3000);
                }
            }
        });
    });

    // Clear workspace
    document.getElementById('clearWorkspace').addEventListener('click', () => {
        robotCanvas.innerHTML = '<div class="drop-zone"><i class="fas fa-plus-circle"></i><p>Drag robot models or parts here to start building!</p></div>';
        robotElements = [];
        selectedElement = null;
        assembledRobot = null;
    });

    // Save project (unchanged, assuming backend is needed as per previous)
    document.getElementById('saveProjectBtn').addEventListener('click', () => {
        if (!window.isLoggedIn) return alert('Login to save projects');
        saveModal.style.display = 'flex';
    });
    document.getElementById('confirmSave').addEventListener('click', () => {
        const config = robotElements.map(el => ({
            type: el.dataset.type,
            model: el.dataset.model,
            x: el.style.left,
            y: el.style.top,
            color: el.style.backgroundColor,
            isAttached: !!el.parentElement.classList.contains('robot-base')
        }));
        fetch('robot_lab.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `action=save_project&project_name=${projectNameInput.value}&robot_config=${JSON.stringify(config)}`
        })
        .then(res => res.json())
        .then(data => {
            alert(data.message);
            saveModal.style.display = 'none';
        });
    });
    document.getElementById('cancelSave').addEventListener('click', () => saveModal.style.display = 'none');

    // Load project (updated to handle assembly)
    document.getElementById('loadProjectBtn').addEventListener('click', () => {
        if (!window.isLoggedIn) return alert('Login to load projects');
        fetch('robot_lab.php?action=load_projects')
        .then(res => res.json())
        .then(data => {
            projectsList.innerHTML = '';
            data.projects.forEach(proj => {
                const item = document.createElement('div');
                item.classList.add('project-item');
                item.innerHTML = `<h4>${proj.project_name}</h4><p>${new Date(proj.created_at).toLocaleString()}</p>`;
                item.addEventListener('click', () => {
                    const config = JSON.parse(proj.robot_config);
                    robotCanvas.innerHTML = '';
                    config.forEach(c => {
                        if (c.model) {
                            createRobotBase(c.type, c.model, parseInt(c.x), parseInt(c.y));
                        } else if (c.isAttached) {
                            attachPartToRobot(c.type, parseInt(c.x), parseInt(c.y));
                        } else {
                            createStandalonePart(c.type, parseInt(c.x), parseInt(c.y));
                        }
                    });
                    loadModal.style.display = 'none';
                });
                projectsList.appendChild(item);
            });
            loadModal.style.display = 'flex';
        });
    });
    document.getElementById('cancelLoad').addEventListener('click', () => loadModal.style.display = 'none');
});